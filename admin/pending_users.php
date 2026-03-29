<?php
require __DIR__ . '/../config/db.php';

$stmt = $pdo->query("SELECT UserID, FullName, Email FROM users WHERE Status = 'Pending' ORDER BY UserID DESC");
$pending = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Pending Users</title>
  <link rel="stylesheet" href="http://localhost/senior/admin/admin.css?v=123">
</head>
<body>
  <div class="container">
    <h1>Pending Users <span class="badge"><?= count($pending) ?></span></h1>

    <table class="table">
      <thead>
        <tr>
          <th>User</th>
          <th>Email</th>
          <th>Registered</th>
          <th>Action</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!count($pending)): ?>
          <tr><td colspan="4">No pending users 🎉</td></tr>
        <?php endif; ?>

        <?php foreach ($pending as $u): ?>
          <tr>
            <td><?= htmlspecialchars($u['FullName']) ?></td>
            <td><?= htmlspecialchars($u['Email']) ?></td>
            <td><?= htmlspecialchars($u['CreatedAt']) ?></td>
            <td>
              <a class="btn btn-back" style="text-decoration:none;"
                 href="user_details.php?id=<?= (int)$u['UserID'] ?>">Open</a>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>

  </div>
</body>
</html>