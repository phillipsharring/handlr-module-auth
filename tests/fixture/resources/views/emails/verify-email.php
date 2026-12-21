<p>Hi <?= htmlspecialchars($name) ?>, verify at <a href="<?= htmlspecialchars($verifyUrl) ?>"><?= htmlspecialchars($verifyUrl) ?></a> within <?= (int) $expiresHours ?> hours.</p>
