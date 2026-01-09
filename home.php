<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: index.html');
    exit;
}
require_once 'db.php';
$uid = $_SESSION['user_id'];
$stmt = $mysqli->prepare('SELECT name,email,created_at,qr_token FROM users WHERE id = ? LIMIT 1');
$stmt->bind_param('i', $uid);
$stmt->execute();
$stmt->bind_result($name, $email, $created_at, $qr_token);
$stmt->fetch();
$stmt->close();
// ensure qr_token exists for this user
if (empty($qr_token)) {
  $newtoken = bin2hex(random_bytes(16));
  $u = $mysqli->prepare('UPDATE users SET qr_token = ? WHERE id = ?');
  if ($u) { $u->bind_param('si', $newtoken, $uid); $u->execute(); $u->close(); $qr_token = $newtoken; }
}
$balStmt = $mysqli->prepare('SELECT COALESCE(SUM(amount),0) FROM transactions WHERE user_id = ? AND status = "confirmed"');
$balStmt->bind_param('i', $uid);
$balStmt->execute();
$balStmt->bind_result($balance);
$balStmt->fetch();
$balStmt->close();

// fetch pending and confirmed transactions for display
$pending = [];
$confirmed = [];
$pStmt = $mysqli->prepare('SELECT id, amount, type, created_at FROM transactions WHERE user_id = ? AND status = "pending" ORDER BY created_at DESC');
if ($pStmt) {
  $pStmt->bind_param('i', $uid);
  $pStmt->execute();
  $pres = $pStmt->get_result();
  if ($pres) {
    while ($r = $pres->fetch_assoc()) { $pending[] = $r; }
    $pres->free();
  }
  $pStmt->close();
}
$cStmt = $mysqli->prepare('SELECT id, amount, type, created_at, confirmed_at FROM transactions WHERE user_id = ? AND status = "confirmed" ORDER BY created_at DESC');
if ($cStmt) {
  $cStmt->bind_param('i', $uid);
  $cStmt->execute();
  $cres = $cStmt->get_result();
  if ($cres) {
    while ($r = $cres->fetch_assoc()) { $confirmed[] = $r; }
    $cres->free();
  }
  $cStmt->close();
}

$mysqli->close();
?>
<?php
function pretty_type_label($t){
  switch($t){
    case 'in': return 'Cash In';
    case 'out': return 'Cash Out';
    case 'transfer_in': return 'Receive';
    case 'transfer_out': return 'Cash Sent';
    default: return htmlspecialchars($t);
  }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Home</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <div class="container">
    <div class="site-header">
      <div>
        <div class="logo">Bank Database</div>
        <div class="small muted">Welcome, <?php echo htmlspecialchars($name); ?></div>
      </div>
      <div class="nav-links">
        <?php if (!empty($_SESSION['is_admin'])): ?>
          <a id="adminLink" href="admin.php">Admin</a>
        <?php else: ?>
          <button id="becomeAdminBtn" class="btn-sm">Become Admin</button>
        <?php endif; ?>
        <a href="logout.php">Log out</a>
      </div>
    </div>
    <div class="card balance-card" style="text-align:center;padding:22px">
      <div class="balance" style="justify-content:center">
        <div class="balance-label">Total Balance</div>
        <div class="balance-amount" id="balance"><?php echo number_format((float)$balance,2); ?></div>
      </div>
    </div>
    <div class="card">
    <?php if (!empty($_SESSION['is_admin'])): ?>
      <p><strong>Admin:</strong> You are an admin.</p>
    <?php endif; ?>
    <div style="display:flex;gap:18px;align-items:flex-start;margin-bottom:8px;flex-wrap:wrap">
      <div style="flex:1;min-width:220px">
        <p>Email: <?php echo htmlspecialchars($email); ?></p>
        <p>Member since: <?php echo htmlspecialchars($created_at); ?></p>
        <div style="margin:12px 0">
          <button id="cashIn">Cash In</button>
          <button id="cashOut">Cash Out</button>
          <button id="sendCash">Send Cash</button>
        </div>
      </div>
      <div style="width:180px;flex:0 0 180px;text-align:center">
        <?php
          $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
          $host = $_SERVER['HTTP_HOST'];
          $base = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');
          $qrUrl = $scheme . '://' . $host . $base . '/qr_view.php?token=' . urlencode($qr_token);
        ?>
        <div id="accountQr" style="width:160px;height:160px;margin:0 auto;padding:6px;background:#fff;display:flex;align-items:center;justify-content:center;border:3px solid #fff"></div>
        <div class="small muted" style="margin-top:6px">Scan to view</div>
        <div style="margin-top:6px;font-size:12px;word-break:break-all;display:none">
          <a id="qrLink" href="<?php echo htmlspecialchars($qrUrl); ?>" target="_blank" rel="noopener noreferrer"><?php echo htmlspecialchars($qrUrl); ?></a>
        </div>
        <div style="margin-top:6px;display:none">
          <button id="copyQr" class="btn-sm">Copy URL</button>
        </div>
        <script>
          document.getElementById('copyQr').addEventListener('click', async function(){
            try{ await navigator.clipboard.writeText('<?php echo addslashes($qrUrl); ?>'); alert('QR URL copied to clipboard'); }
            catch(e){ prompt('Copy this URL', '<?php echo addslashes($qrUrl); ?>'); }
          });
          // generate account QR client-side using QRCode.js when available
          (function renderAccountQR(){
            const url = '<?php echo addslashes($qrUrl); ?>';
            const container = document.getElementById('accountQr');
            const make = ()=>{
              try{
                if (typeof QRCode === 'undefined') throw new Error('no lib');
                container.innerHTML = '';
                new QRCode(container, { text: url, width: 148, height: 148, colorDark: '#000000', colorLight: '#ffffff', correctLevel: QRCode.CorrectLevel.H });
              }catch(e){ setTimeout(make,200); }
            };
            make();
          })();
        </script>
      </div>
    </div>
    <!-- Modal for transaction input -->
    <div id="txModal" class="modal-overlay" style="display:none">
      <div class="modal" role="dialog" aria-modal="true" aria-labelledby="txTitle">
        <h3 id="txTitle">New Transaction</h3>
        <div class="row">
          <div style="flex:1">
            <label class="label-small">Amount</label>
            <input id="txAmount" type="number" step="0.01" min="0.01" placeholder="0.00">
          </div>
        </div>
        <div class="row">
          <div style="flex:1">
            <label class="label-small">PIN (4 digits)</label>
            <input id="txPin" type="password" maxlength="4" placeholder="1234">
          </div>
        </div>
        <div class="actions">
          <button id="txCancel" class="btn ghost">Cancel</button>
          <button id="txSubmit" class="btn">Submit</button>
        </div>
      </div>
    </div>
    <!-- Send Cash modal -->
    <div id="sendModal" class="modal-overlay" style="display:none">
      <div class="modal" role="dialog" aria-modal="true" aria-labelledby="sendTitle">
        <h3 id="sendTitle">Send Cash</h3>
        <form id="sendForm" method="post" action="send_cash.php">
          <div class="row"><label class="label-small">Recipient email</label><input name="email" id="sendEmail" type="email" required placeholder="recipient@example.com"></div>
          <div class="row"><label class="label-small">Amount</label><input name="amount" id="sendAmount" type="number" step="0.01" min="0.01" required placeholder="0.00"></div>
          <div class="row"><label class="label-small">Your PIN (4 digits)</label><input name="code" id="sendPin" type="password" maxlength="4" required placeholder="1234"></div>
          <div class="actions"><button type="button" id="sendCancel" class="btn ghost">Cancel</button><button type="submit" class="btn">Continue</button></div>
        </form>
      </div>
    </div>
    <h2 style="margin-top:18px">Pending Requests</h2>
    <div class="table-wrapper">
    <table style="width:100%;border-collapse:collapse;margin-top:8px;min-width:700px">
      <thead>
        <tr><th>ID</th><th>Amount</th><th>Type</th><th>Created At</th></tr>
      </thead>
      <tbody>
<?php if (!empty($pending)): foreach($pending as $t): ?>
        <tr>
          <td><?php echo htmlspecialchars($t['id']); ?></td>
          <td><?php echo number_format((float)$t['amount'],2); ?></td>
          <td><?php echo pretty_type_label($t['type']); ?></td>
          <td><?php echo htmlspecialchars($t['created_at']); ?></td>
        </tr>
<?php endforeach; else: ?>
        <tr><td colspan="4">No pending requests</td></tr>
<?php endif; ?>
      </tbody>
    </table>
    </div>

    <h2 style="margin-top:18px">Confirmed Transactions</h2>
    <div class="table-wrapper">
    <table style="width:100%;border-collapse:collapse;margin-top:8px;min-width:700px">
      <thead>
        <tr><th>ID</th><th>Amount</th><th>Type</th><th>Created At</th><th>Confirmed At</th></tr>
      </thead>
      <tbody>
<?php if (!empty($confirmed)): foreach($confirmed as $t): ?>
        <tr>
          <td><?php echo htmlspecialchars($t['id']); ?></td>
          <td><?php echo number_format((float)$t['amount'],2); ?></td>
          <td><?php echo pretty_type_label($t['type']); ?></td>
          <td><?php echo htmlspecialchars($t['created_at']); ?></td>
          <td><?php echo htmlspecialchars($t['confirmed_at']); ?></td>
        </tr>
<?php endforeach; else: ?>
        <tr><td colspan="5">No confirmed transactions</td></tr>
<?php endif; ?>
      </tbody>
    </table>
    </div>
  </div>
  <script>
    // include QRCode library dynamically
    (function(){
      const s = document.createElement('script');
      s.src = 'https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js';
      document.head.appendChild(s);
    })();
    // Modal-driven transaction flow
    let txType = 'in';
    document.getElementById('cashIn').addEventListener('click', ()=> openTxModal('in') );
    document.getElementById('cashOut').addEventListener('click', ()=> openTxModal('out') );
    function openTxModal(type){ txType = type; document.getElementById('txTitle').textContent = (type==='in'?'Cash In':'Cash Out'); document.getElementById('txAmount').value=''; document.getElementById('txPin').value=''; document.getElementById('txModal').style.display='flex'; document.getElementById('txAmount').focus(); }
    document.getElementById('txCancel').addEventListener('click', ()=> document.getElementById('txModal').style.display='none');
    document.getElementById('sendCash').addEventListener('click', ()=> { document.getElementById('sendModal').style.display='flex'; document.getElementById('sendEmail').focus(); });
    document.getElementById('sendCancel').addEventListener('click', ()=> document.getElementById('sendModal').style.display='none');
    // Become Admin button handler
    const promoteBtn = document.getElementById('becomeAdminBtn');
    if (promoteBtn){
      promoteBtn.addEventListener('click', async function(){
        if (!confirm('Become admin? This will give you admin privileges.')) return;
        try{
          const res = await fetch('promote_self.php',{method:'POST',credentials:'same-origin'});
          const j = await res.json();
          if (j.success){
            // replace button with link
            const nav = promoteBtn.parentElement;
            const a = document.createElement('a'); a.href='admin.php'; a.id='adminLink'; a.textContent='Admin';
            nav.insertBefore(a,promoteBtn);
            promoteBtn.remove();
            alert('You are now an admin');
          } else alert('Error: '+(j.error||'unknown'));
        }catch(e){ alert('Network error'); }
      });
    }
    document.getElementById('txSubmit').addEventListener('click', async function(){
      const amt = document.getElementById('txAmount').value;
      const pin = document.getElementById('txPin').value;
      const num = parseFloat(amt);
      if (isNaN(num) || num <= 0) return alert('Enter a valid amount');
      if (!/^[0-9]{4}$/.test(pin)) return alert('Enter a 4-digit PIN');
      const form = new FormData(); form.append('type', txType); form.append('amount', num); form.append('code', pin);
      try{
        const res = await fetch('transaction.php', { method:'POST', body: form, credentials:'same-origin' });
        if (!res.ok){ const txt = await res.text(); return alert('Server error: '+res.status+'\n'+txt); }
        const j = await res.json();
        if (j.success){
          if (j.pending) alert('Request submitted and is pending admin confirmation.');
          else if (j.balance){ document.getElementById('balance').textContent = parseFloat(j.balance).toFixed(2); alert('Transaction successful'); }
          else alert('Request submitted');
          document.getElementById('txModal').style.display='none';
          refreshHome();
        } else alert('Error: '+(j.error||'unknown'));
      }catch(e){ alert('Network error'); }
    });
    // Poll server for updates to pending/confirmed and balance
    async function refreshHome(){
      try{
        const res = await fetch('home_data.php', { credentials: 'same-origin' });
        if (!res.ok) return;
        const j = await res.json();
        if (!j.success) return;
        // update balance
        const balEl = document.getElementById('balance');
        if (balEl) balEl.textContent = parseFloat(j.balance).toFixed(2);
        // update pending table
        const pendingTbody = document.querySelector('h2:nth-of-type(1) + .table-wrapper table tbody') || document.querySelectorAll('table')[0].querySelector('tbody');
        if (pendingTbody){
          pendingTbody.innerHTML = '';
          if (j.pending && j.pending.length){
            j.pending.forEach(t=>{
              const tr = document.createElement('tr');
              const label = mapType(t.type);
              tr.innerHTML = `<td>${escapeHtml(t.id)}</td><td>${parseFloat(t.amount).toFixed(2)}</td><td class="type-${escapeHtml(t.type)}">${escapeHtml(label)}</td><td>${escapeHtml(t.created_at)}</td>`;
              pendingTbody.appendChild(tr);
            });
          } else {
            pendingTbody.innerHTML = '<tr><td colspan="4">No pending requests</td></tr>';
          }
        }
        // update confirmed table
        const confirmedTbody = document.querySelector('h2:nth-of-type(2) + .table-wrapper table tbody') || document.querySelectorAll('table')[1].querySelector('tbody');
        if (confirmedTbody){
          confirmedTbody.innerHTML = '';
            if (j.confirmed && j.confirmed.length){
              j.confirmed.forEach(t=>{
                const tr = document.createElement('tr');
                const label = mapType(t.type);
                tr.innerHTML = `<td>${escapeHtml(t.id)}</td><td>${parseFloat(t.amount).toFixed(2)}</td><td class="type-${escapeHtml(t.type)}">${escapeHtml(label)}</td><td>${escapeHtml(t.created_at)}</td><td>${escapeHtml(t.confirmed_at||'')}</td>`;
                confirmedTbody.appendChild(tr);
              });
          } else {
            confirmedTbody.innerHTML = '<tr><td colspan="5">No confirmed transactions</td></tr>';
          }
        }
      }catch(e){ /* ignore */ }
    }
    function escapeHtml(s){ if (s===null||s===undefined) return ''; return String(s).replace(/[&<>"']/g, c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":"&#39;"})[c]); }
    function mapType(t){
      if (!t) return '';
      switch(t){
        case 'in': return 'Cash In';
        case 'out': return 'Cash Out';
        case 'transfer_in': return 'Receive';
        case 'transfer_out': return 'Cash Sent';
        default: return t;
      }
    }
    // initial refresh and poll every 5 seconds
    refreshHome();
    setInterval(refreshHome, 5000);
    // QR zoom modal
    function openQRModal(url){
      const modal = document.getElementById('qrModal');
      const container = document.getElementById('qrZoom');
      modal.style.display='flex';
      container.innerHTML='';
      const make = ()=>{ try{ if (typeof QRCode === 'undefined') throw new Error('no lib'); new QRCode(container, { text: url, width: 420, height: 420, colorDark:'#000000', colorLight:'#ffffff', correctLevel: QRCode.CorrectLevel.H }); } catch(e){ setTimeout(make,200); } };
      make();
    }
    document.addEventListener('click', function(e){ if (e.target && e.target.id==='qrModal' ) { document.getElementById('qrModal').style.display='none'; document.getElementById('qrZoom').innerHTML=''; } });
  </script>
  <!-- QR Zoom Modal -->
  <div id="qrModal" class="modal-overlay" style="display:none;align-items:center;justify-content:center">
    <div class="modal" role="dialog" aria-modal="true" style="max-width:520px;max-height:92vh;padding:8px;">
      <div style="text-align:right"><button onclick="document.getElementById('qrModal').style.display='none';document.getElementById('qrZoom').innerHTML='';" class="btn-sm">Close</button></div>
      <div id="qrZoom" style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;padding:8px;background:#fff"></div>
    </div>
  </div>
  
</body>
</html>
