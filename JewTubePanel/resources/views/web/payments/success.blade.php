<!-- success.blade.php -->
<html>
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script>
      // Deep link back to your app
      window.location = "jewtube://paySuccess?session_id={{ $sessionId }}";
    </script>
  </head>
  <body>
    Redirigiendo a la app...
  </body>
</html>
