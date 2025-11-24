<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <title>Register - AI Mail Integration</title>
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
        <h1>Register your account</h1>

        <form id="registerForm">
          <input type="hidden" id="redirect" value="{{ $redirect ?? '' }}">
          {{ csrf_field() }}
          <div style="margin:10px;">
            <input type="text" name="name" placeholder="Name" required>
          </div>
          <div style="margin:10px;">
            <input type="email" name="email" placeholder="Email" required>
          </div>
          <div style="margin:10px;">
            <input type="password" name="password" placeholder="Password" required>
          </div>

          <button type="submit">Register</button>
        </form>
        <a href="{{ url('/login') }}?redirect={{ urlencode($redirect) }}">Already have an account? Login</a>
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

      document.getElementById("registerForm").addEventListener("submit", async function(e) {
        e.preventDefault();
        const formData = new FormData(this);
        const redirectUrl = "{{ url('/login') }}?redirect={{ urlencode($redirect) }}";

        try {
          const response = await fetch("{{ url('/api/register') }}", {
            method: "POST",
            headers: {
              "Accept": "application/json",
              "X-CSRF-TOKEN": document.querySelector('input[name="_token"]').value
            },
            body: formData
          });

          const data = await response.json();

          if (data.success) {
            showWpNotice("Registration successful!", "success");

            if (redirectUrl) {
              // window.location.href = redirectUrl;
            }
          } else {
            showWpNotice("Error: " + (data.errors.email[0] || "Something went wrong"), "error");
          }
        } catch (err) {
          showWpNotice("Error submitting form: " + err.message, "error");
        }
      });
    </script>
</body>

</html>