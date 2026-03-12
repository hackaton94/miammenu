<?php
// Script temporaire pour générer le hash du mot de passe
echo "Hash pour 'password': " . password_hash('password', PASSWORD_DEFAULT) . "\n";
echo "Vérification: " . (password_verify('password', password_hash('password', PASSWORD_DEFAULT)) ? 'OK' : 'ERREUR') . "\n";
?>
