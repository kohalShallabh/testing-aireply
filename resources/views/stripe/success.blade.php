<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Successful</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f7f9fc;
            padding: 0;
            margin: 0;
        }

        .container {
            max-width: 600px;
            margin: 80px auto;
            background: #fff;
            padding: 40px;
            border-radius: 12px;
            text-align: center;
            box-shadow: 0 5px 30px rgba(0,0,0,0.08);
        }

        h2 {
            color: #2ecc71;
            font-size: 32px;
            margin-bottom: 10px;
        }

        p {
            font-size: 18px;
            color: #555;
            line-height: 1.6;
        }

        .checkmark {
            font-size: 70px;
            color: #2ecc71;
        }

        .btn {
            margin-top: 25px;
            display: inline-block;
            background: #3498db;
            color: #fff;
            padding: 14px 28px;
            border-radius: 6px;
            text-decoration: none;
            font-size: 18px;
        }
        
        .btn:hover {
            background: #2980b9;
        }
    </style>

</head>
<body>

    <div class="container">
        <div class="checkmark">✔</div>
        <h2>Payment Successful!</h2>
        <p>Your subscription payment has been processed successfully.</p>
        <p>You can now return to your dashboard and start using the platform.</p>

        <?php
          $siteUrl = isset($_GET['site_url']) ? urldecode($_GET['site_url'])."/wp-admin/admin.php?page=cf7-ai-mail-integration" : null;
        ?>
        <a href="{{ $siteUrl }}" class="btn">Go to Dashboard</a>
    </div>

</body>
</html>
