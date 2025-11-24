<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Login - AI Mail Integration</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
    body {
      font-family: Arial, sans-serif;
      background: #2271b1;
      display: flex;
      justify-content: center;
      align-items: center;
      height: 100vh;
    }

    .card {
      background: #fff;
      padding: 30px;
      border-radius: 12px;
      box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
      width: 360px;
      text-align: center;
    }

    input,
    button {
      width: 100%;
      margin-top: 10px;
      padding: 10px;
      border-radius: 8px;
      border: 1px solid #ccc;
    }

    button {
      background: #2271b1;
      color: white;
      border: none;
      cursor: pointer;
    }

    button:hover {
      background: #165a8a;
    }

    a {
      display: block;
      margin-top: 10px;
      color: #2271b1;
      text-decoration: none;
    }

    .notice {
      position: relative;
      padding: 12px 15px;
      margin: 10px 0;
      border-left: 4px solid #2271b1;
      background: #f0f6fc;
      border-radius: 3px;
      font-family: sans-serif;
    }

    .notice-success {
      border-left-color: #00a32a;
      background: #ecfdf3;
    }

    .notice-error {
      border-left-color: #d63638;
      background: #fcf0f1;
    }

    .notice-warning {
      border-left-color: #f0b849;
      background: #fff8e5;
    }

    .notice-info {
      border-left-color: #72aee6;
      background: #f0f6fc;
    }

    .notice p {
      margin: 0;
    }

    .notice.is-dismissible::after {
      content: "×";
      position: absolute;
      top: 10px;
      right: 15px;
      cursor: pointer;
      font-weight: bold;
      color: #555;
    }

    .notice.is-dismissible::after:hover {
      color: #000;
    }
  </style>
</head>
<body>
  <div style="display: flex; gap: 40px; flex-direction: column; align-items: center; justify-content: center;">
    <img style="width: 80%;" src="{{asset('/images/logo2.png')}}" alt="Logo">
    <div class="card">
      <h2>Login to Continue</h2>
      <form id="loginForm">
        <input type="email" id="email" placeholder="Email" required>
        <input type="password" id="password" placeholder="Password" required>
        <button type="submit">Login</button>
      </form>
      <a href="{{ url('/register') }}?redirect={{ urlencode($redirect) }}">Don’t have an account? Register</a>
    </div>
  </div>

  <script>
    function showWpNotice(message, type = "success") {
      const notice = document.createElement('div');
      notice.className = `notice notice-${type} is-dismissible`;
      notice.innerHTML = `<p>${message}</p>`;

      // Append to top of admin area or body
      const wpContent = document.querySelector('.card') || document.body;
      wpContent.prepend(notice);

      // Fade out after 2 seconds
      setTimeout(() => {
        notice.style.transition = "opacity 0.5s ease, margin 0.5s ease";
        notice.style.opacity = "0";
        notice.style.margin = "0";
        setTimeout(() => notice.remove(), 500);
      }, 2000);
    }
    document.getElementById('loginForm').addEventListener('submit', async function(e) {
      e.preventDefault();

      const data = {
        email: document.getElementById('email').value,
        password: document.getElementById('password').value,
      };

      const response = await fetch('/api/login', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(data)
      });

      const result = await response.json();
      if (result.success) {
        localStorage.setItem('jwt_token', result.token);
        window.location.href = decodeURIComponent("{{ $redirect }}")+'&token=' + result.token;
      } else {
        // alert(result.error || 'Login failed');
        showWpNotice(result.error , "error");
      }
    });
  </script>
</body>
</html>
