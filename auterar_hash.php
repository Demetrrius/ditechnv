<?php
// Substitua 'sua_senha' pela senha que deseja criptografar
$senha_gerada = password_hash('admin@1234', PASSWORD_BCRYPT);
echo "Seu novo Hash: " . $senha_gerada;
?>
