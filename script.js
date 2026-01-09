document.getElementById('registerForm').addEventListener('submit', async function(e){
  e.preventDefault();
  const status = document.getElementById('status');
  status.textContent = 'Saving...';
  const form = new FormData(this);
  try{
    const res = await fetch('save.php', { method: 'POST', body: form });
    const json = await res.json();
    if(json.success){
      status.textContent = 'Saved successfully.';
      this.reset();
    } else {
      status.textContent = 'Error: ' + (json.error||'unknown');
    }
  }catch(err){
    status.textContent = 'Network or server error.';
  }
});
