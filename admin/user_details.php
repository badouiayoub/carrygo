<?php
require __DIR__ . '/../config/db.php';

$userId = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare("SELECT * FROM users WHERE UserID = ?");
$stmt->execute([$userId]);
$u = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$u) {
  echo "<!doctype html><html><head><title>User Not Found</title><link rel='stylesheet' href='http://localhost/senior/admin/admin.css?v=123'></head><body><div class='container'><h1>User Not Found</h1><p>The requested user does not exist or has been deleted.</p><a class='btn btn-back' href='pending_users.php'>← Back to Pending Users</a></div></body></html>";
  exit;
}
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>User Details</title>
  <link rel="stylesheet" href="http://localhost/senior/admin/admin.css?v=123">
</head>
<body>
  <div class="container">
    <a class="btn btn-back" href="pending_users.php">← Back</a>
    <h1>User Details</h1>

    <div class="card">
      <div class="info">
        <h3><?= htmlspecialchars($u['FullName']) ?></h3>

        <div class="row"><label>Email:</label> <?= htmlspecialchars($u['Email']) ?></div>
        <div class="row"><label>Phone:</label> <?= htmlspecialchars($u['PhoneNumber'] ?? '') ?></div>
        <div class="row"><label>Country:</label> <?= htmlspecialchars($u['Country'] ?? '') ?></div>
        <div class="row"><label>City:</label> <?= htmlspecialchars($u['City'] ?? '') ?></div>

        <hr>

        <div class="row"><label>Card ID:</label> <?= htmlspecialchars($u['card_id'] ?? '') ?></div>
        <div class="row"><label>Expiry Date:</label> <?= htmlspecialchars($u['expiry_date'] ?? '') ?></div>

        <hr>

        <form method="post" action="verify_action.php" id="verifyForm">
          <input type="hidden" name="user_id" value="<?= (int)$u['UserID'] ?>">
          <input type="hidden" name="reason" id="reasonInput" value="">
          <input type="hidden" name="status" id="statusInput" value="">

          <button class="btn btn-accept" name="status" value="accepted" type="submit">Accept</button>

          <button class="btn btn-reject" type="button" onclick="rejectUser()">Reject</button>
        </form>
      </div>

      <div class="images">
        <h3>Verification Images</h3>

        <div class="img-grid">
          <div class="img-box">
            <div class="img-title">ID Image</div>
            <?php if (!empty($u['IDImage'])): ?>
              <img src="../pics/<?= htmlspecialchars($u['IDImage']) ?>" alt="ID Image">
            <?php else: ?>
              <p>No ID image.</p>
            <?php endif; ?>
          </div>

          <div class="img-box">
            <div class="img-title">Selfie Image</div>
            <?php if (!empty($u['SelfieImage'])): ?>
              <img src="../pics/<?= htmlspecialchars($u['SelfieImage']) ?>" alt="Selfie Image">
            <?php else: ?>
              <p>No selfie image.</p>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>
  </div>

<script>
function rejectUser() {
  const reason = prompt("Write the rejection reason (optional):");
  if (reason === null) return;

  document.getElementById("reasonInput").value = reason.trim();
  document.getElementById("statusInput").value = "rejected";
  document.getElementById("verifyForm").submit();
}
</script>
</body>
</html>