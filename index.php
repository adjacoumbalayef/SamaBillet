<?php
session_start();
require_once __DIR__ . '/connexion.php';
function h($valeur) {
    return htmlspecialchars((string)$valeur, ENT_QUOTES, 'UTF-8');
}
$erreur = '';
$billet = null;
if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}
$modes = [
    'wave' => 'Wave',
    'orange_money' => 'Orange Money',
    'carte_bancaire' => 'Carte bancaire',
    'especes' => 'Espèces'
];
$villes = [
    'Dakar', 'Thiès', 'Saint-Louis',
    'Mbour', 'Kaolack', 'Ziguinchor'
];
$prixUnitaire = 2500;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfRecu = $_POST['csrf'] ?? '';
    if (!is_string($csrfRecu) ||
        !hash_equals($_SESSION['csrf'], $csrfRecu)) {
        $erreur = 'Formulaire expiré. Recharge la page.';
    } else {
        $nom = trim($_POST['nom'] ?? '');
        $prenom = trim($_POST['prenom'] ?? '');
        $telephone = trim($_POST['telephone'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $depart = $_POST['depart'] ?? '';
        $destination = $_POST['destination'] ?? '';
        $date = $_POST['date_depart'] ?? '';
        $heure = $_POST['heure_depart'] ?? '';
        $places = filter_var(
            $_POST['nombre_places'] ?? 1,
            FILTER_VALIDATE_INT
        );
        $mode = $_POST['mode_paiement'] ?? '';
        if (
            $nom === '' ||
            $prenom === '' ||
            $telephone === '' ||
            !in_array($depart, $villes, true) ||
            !in_array($destination, $villes, true) ||
            $depart === $destination ||
            !in_array($mode, array_keys($modes), true) ||
            !$places || $places < 1 || $places > 10
        ) {
            $erreur = 'Vérifie les informations du formulaire.';
        } elseif (
            $email !== '' &&
            !filter_var($email, FILTER_VALIDATE_EMAIL)
        ) {
            $erreur = 'Adresse e-mail invalide.';
        } elseif (
            !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) ||
            !preg_match('/^\d{2}:\d{2}$/', $heure)
        ) {
            $erreur = 'Date ou heure invalide.';
        } else {
            $timestamp = strtotime("$date $heure");
            if (!$timestamp || $timestamp <= time()) {
                $erreur = 'Choisis une date et une heure futures.';
            } else {
                $dateDepart = date('Y-m-d H:i:s', $timestamp);
                $expiration = date(
                    'Y-m-d H:i:s',
                    $timestamp + (5 * 60 * 60)
                );
                $montant = $prixUnitaire * $places;
                $reference = 'SB-' . strtoupper(bin2hex(random_bytes(5)));
                $numero = 'BIL-' . strtoupper(bin2hex(random_bytes(5)));
                $jetonQR = bin2hex(random_bytes(32));
                try {
                    $sql = "INSERT INTO billets (
                        reference, numero_billet, nom, prenom,
                        telephone, email, depart, destination,
                        date_depart, nombre_places, prix_unitaire,
                        montant_total, mode_paiement, statut_paiement,
                        jeton_qr, expiration
                    ) VALUES (
                        :reference, :numero, :nom, :prenom,
                        :telephone, :email, :depart, :destination,
                        :date_depart, :places, :prix_unitaire,
                        :montant, :mode, 'simule',
                        :jeton_qr, :expiration
                    )";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([
                        'reference' => $reference,
                        'numero' => $numero,
                        'nom' => $nom,
                        'prenom' => $prenom,
                        'telephone' => $telephone,
                        'email' => $email !== '' ? $email : null,
                        'depart' => $depart,
                        'destination' => $destination,
                        'date_depart' => $dateDepart,
                        'places' => $places,
                        'prix_unitaire' => $prixUnitaire,
                        'montant' => $montant,
                        'mode' => $mode,
                        'jeton_qr' => $jetonQR,
                        'expiration' => $expiration
                    ]);
                    $billet = [
                        'reference' => $reference,
                        'numero_billet' => $numero,
                        'nom' => $nom,
                        'prenom' => $prenom,
                        'telephone' => $telephone,
                        'depart' => $depart,
                        'destination' => $destination,
                        'date_depart' => $dateDepart,
                        'nombre_places' => $places,
                        'montant_total' => $montant,
                        'mode_paiement' => $mode,
                        'jeton_qr' => $jetonQR,
                        'expiration' => $expiration
                    ];
                    // Empêche une nouvelle soumission accidentelle.
                    $_SESSION['csrf'] = bin2hex(random_bytes(32));
                } catch (PDOException $e) {
                    error_log($e->getMessage());
                    $erreur = "Impossible d'enregistrer le billet. Vérifie la base de données.";
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SamaBillet - Billetterie de transport</title>
    <link rel="stylesheet" href="/samabillet/css/style.css?v=2">
</head>
<body>
<header>
    <div class="header-contenu">
        <div>
            <div class="logo">Sama<span>Billet</span></div>
            <p class="slogan">Votre trajet, votre billet, en toute simplicité.</p>
        </div>
        <div class="badge-header">BILLETTERIE DE BUS</div>
    </div>
</header>
<main>
    <section class="intro">
        <h1>Réservez votre <span>voyage en bus</span></h1>
        <p>Remplissez le formulaire et générez votre billet avec QR code.</p>
    </section>
    <?php if ($erreur !== ''): ?>
        <div class="erreur"><?= h($erreur) ?></div>
    <?php endif; ?>
    <div class="layout">
        <section class="panel form-panel">
            <div class="etapes">
                <span class="etape-numero">1</span> Voyageur
                <span>→</span>
                <span class="etape-numero">2</span> Paiement simulé
                <span>→</span>
                <span class="etape-numero">3</span> Billet
            </div>
            <h2>Informations du voyageur</h2>
            <form method="POST">
                <input type="hidden" name="csrf"
                       value="<?= h($_SESSION['csrf']) ?>">
                <div class="ligne">
                    <div class="champ">
                        <label for="prenom">Prénom *</label>
                        <input id="prenom" name="prenom"
                               maxlength="100" required
                               value="<?= h($_POST['prenom'] ?? '') ?>">
                    </div>
                    <div class="champ">
                        <label for="nom">Nom *</label>
                        <input id="nom" name="nom"
                               maxlength="100" required
                               value="<?= h($_POST['nom'] ?? '') ?>">
                    </div>
                </div>
                <div class="ligne">
                    <div class="champ">
                        <label for="telephone">Téléphone *</label>
                        <input id="telephone" name="telephone"
                               maxlength="30" required
                               value="<?= h($_POST['telephone'] ?? '') ?>">
                    </div>
                    <div class="champ">
                        <label for="email">E-mail (facultatif)</label>
                        <input id="email" name="email" type="email"
                               maxlength="190"
                               value="<?= h($_POST['email'] ?? '') ?>">
                    </div>
                </div>
                <div class="ligne">
                    <div class="champ">
                        <label for="depart">Départ *</label>
                        <select id="depart" name="depart" required>
                            <?php foreach ($villes as $ville): ?>
                                <option value="<?= h($ville) ?>"
                                    <?= (($_POST['depart'] ?? 'Dakar') === $ville)
                                        ? 'selected' : '' ?>>
                                    <?= h($ville) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="champ">
                        <label for="destination">Destination *</label>
                        <select id="destination" name="destination" required>
                            <?php foreach ($villes as $ville): ?>
                                <option value="<?= h($ville) ?>"
                                    <?= (($_POST['destination'] ?? 'Thiès') === $ville)
                                        ? 'selected' : '' ?>>
                                    <?= h($ville) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="ligne">
                    <div class="champ">
                        <label for="date_depart">Date de départ *</label>
                        <input type="date" id="date_depart"
                               name="date_depart"
                               min="<?= date('Y-m-d') ?>"
                               value="<?= h($_POST['date_depart'] ?? date('Y-m-d', strtotime('+1 day'))) ?>"
                               required>
                    </div>
                    <div class="champ">
                        <label for="heure_depart">Heure de départ *</label>
                        <input type="time" id="heure_depart"
                               name="heure_depart"
                               value="<?= h($_POST['heure_depart'] ?? '10:00') ?>"
                               required>
                    </div>
                </div>
                <div class="champ">
                    <label for="nombre_places">Nombre de places *</label>
                    <select id="nombre_places" name="nombre_places">
                        <?php for ($i = 1; $i <= 10; $i++): ?>
                            <option value="<?= $i ?>"
                                <?= ((int)($_POST['nombre_places'] ?? 1) === $i)
                                    ? 'selected' : '' ?>>
                                <?= $i ?> place<?= $i > 1 ? 's' : '' ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                </div>
                <h2>Mode de paiement</h2>
                <div class="modes-paiement">
                    <?php foreach ([
                        'wave' => 'Wave',
                        'orange_money' => 'Orange Money',
                        'carte_bancaire' => 'Carte bancaire',
                        'especes' => 'Espèces'
                    ] as $valeur => $libelle): ?>
                        <label class="mode">
                            <input type="radio" name="mode_paiement"
                                   value="<?= h($valeur) ?>"
                                <?= (($_POST['mode_paiement'] ?? 'wave') === $valeur)
                                    ? 'checked' : '' ?>>
                            <span><?= h($libelle) ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
                <div class="total">
                    <div>
                        <small>Montant total estimé</small><br>
                        <strong id="montant">2 500 F CFA</strong>
                    </div>
                    <span id="labelPlaces">1 place</span>
                </div>
                <button class="bouton" type="submit">
                    Confirmer et générer le billet
                </button>
                <p class="aide">
                    Démonstration uniquement : aucun paiement réel n'est effectué.
                    Tarif d'exemple : 2 500 F CFA par place.
                </p>
            </form>
        </section>
        <section class="panel ticket-panel">
            <?php if ($billet): ?>
                <div class="billet" id="billet">
                    <div class="billet-entete">
                        <div class="billet-logo">SamaBillet</div>
                        <small>BILLET DE VOYAGE EN BUS</small>
                    </div>
                    <div class="billet-trajet">
                        <div>
                            <div class="libelle">Départ</div>
                            <div class="ville"><?= h($billet['depart']) ?></div>
                        </div>
                        <div class="fleche">→</div>
                        <div style="text-align:right">
                            <div class="libelle">Destination</div>
                            <div class="ville"><?= h($billet['destination']) ?></div>
                        </div>
                    </div>
                    <div class="billet-corps">
                        <div class="details-billet">
                            <div class="detail">
                                <small>Voyageur</small>
                                <strong><?= h($billet['prenom'] . ' ' . $billet['nom']) ?></strong>
                            </div>
                            <div class="detail">
                                <small>Téléphone</small>
                                <strong><?= h($billet['telephone']) ?></strong>
                            </div>
                            <div class="detail">
                                <small>Départ prévu</small>
                                <strong><?= h(date('d/m/Y à H:i', strtotime($billet['date_depart']))) ?></strong>
                            </div>
                            <div class="detail">
                                <small>Nombre de places</small>
                                <strong><?= (int)$billet['nombre_places'] ?></strong>
                            </div>
                        </div>
                        <div class="numero-billet">
                            <small>Numéro du billet</small>
                            <strong><?= h($billet['numero_billet']) ?></strong>
                            <small>Référence : <?= h($billet['reference']) ?></small>
                        </div>
                        <div class="qr-section">
                            <div>
                                <img
                                    alt="QR code du billet"
                                    src="https://api.qrserver.com/v1/create-qr-code/?size=180x180&amp;data=<?= rawurlencode($billet['jeton_qr']) ?>">
                                <p class="aide">Présentez ce QR code au contrôle.</p>
                            </div>
                            <div class="expiration">
                                <small>Expiration du billet</small>
                                <strong><?= h(date('d/m/Y à H:i', strtotime($billet['expiration']))) ?></strong>
                                <small>5 heures après le départ prévu</small>
                            </div>
                        </div>
                        <div class="resume-paiement">
                            <div>
                                <small>Montant total</small>
                                <strong><?= number_format((float)$billet['montant_total'], 0, ',', ' ') ?> F CFA</strong>
                            </div>
                            <div>
                                <small>Mode de paiement</small>
                                <strong><?= h($modes[$billet['mode_paiement']]) ?></strong>
                                <div class="statut-simule">PAIEMENT SIMULÉ</div>
                            </div>
                        </div>
                        <p class="note-billet">
                            Prototype de démonstration : aucun paiement réel n'a été encaissé.
                            Le QR code est généré par un service externe et nécessite Internet.
                        </p>
                    </div>
                </div>
                <button class="bouton bouton-imprimer no-print"
                        type="button" onclick="window.print()">
                    Imprimer / Enregistrer en PDF
                </button>
            <?php else: ?>
                <div class="billet-vide">
                    <div style="font-size:42px">🎟️</div>
                    <strong>Votre billet apparaîtra ici</strong>
                    <p>Complétez le formulaire et cliquez sur « Confirmer et générer le billet ».</p>
                    <p class="aide">
                        Le billet contiendra le trajet, le QR code, le montant et l'heure d'expiration.
                    </p>
                </div>
            <?php endif; ?>
        </section>
    </div>
</main>
<footer>SamaBillet © <?= date('Y') ?> · Prototype de démonstration</footer>
<script>
const selectPlaces = document.getElementById('nombre_places');
const montant = document.getElementById('montant');
const labelPlaces = document.getElementById('labelPlaces');
function actualiserMontant() {
    const nombre = Number(selectPlaces.value || 1);
    montant.textContent =
        new Intl.NumberFormat('fr-FR').format(nombre * 2500) + ' F CFA';
    labelPlaces.textContent =
        nombre + ' place' + (nombre > 1 ? 's' : '');
}
selectPlaces.addEventListener('change', actualiserMontant);
actualiserMontant();
</script>
</body>
</html>