async function postForm(url, formEl, statusEl){
  const form = new FormData(formEl);
  statusEl.textContent = 'Processing...';
  try{
    const res = await fetch(url, { method: 'POST', body: form, credentials: 'same-origin' });
    // show non-OK status quickly
    if (!res.ok) {
      const text = await res.text();
      statusEl.textContent = `Server error ${res.status}: ${text.substring(0,300)}`;
      return;
    }
    let json;
    try {
      json = await res.json();
    } catch(parseErr){
      const text = await res.text();
      statusEl.textContent = 'Invalid JSON response: ' + text.substring(0,300);
      return;
    }
    if(json.success){
      if (json.is_admin) window.location.href = 'admin.php';
      else window.location.href = 'home.php';
    } else {
      statusEl.textContent = json.error || 'Unknown error';
    }
  } catch(e){
    statusEl.textContent = 'Network or server error: ' + (e.message || e);
  }
}

// Login form
const loginForm = document.getElementById('loginForm');
if(loginForm){
  loginForm.addEventListener('submit', function(e){
    e.preventDefault();
    postForm('login.php', this, document.getElementById('status'));
  });
}

// Signup form
const signupForm = document.getElementById('signupForm');
if(signupForm){
  signupForm.addEventListener('submit', function(e){
    e.preventDefault();
    postForm('signup.php', this, document.getElementById('status'));
  });
}
