<?php
// Échapper une valeur avant de l'afficher dans la page
function e($valeur){
  return htmlspecialchars((string) $valeur, ENT_QUOTES, 'UTF-8');
}

// Petites icônes SVG utilisées dans l'interface
function icone($nom){
  $icones = array(
    'logo'       => '<path d="M3 21h18"/><path d="M5 21V10"/><path d="M19 21V10"/><path d="M9 21V10"/><path d="M15 21V10"/><path d="M2 10l10-6 10 6z"/>',
    'congres'    => '<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>',
    'activites'  => '<path d="M12 2l3 6 6 .9-4.5 4.3 1 6.3L12 16.5 6.5 19.5l1-6.3L3 8.9 9 8z"/>',
    'lieu'       => '<path d="M12 21s-7-6.1-7-11a7 7 0 0 1 14 0c0 4.9-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/>',
    'fleche'     => '<path d="M5 12h14"/><path d="M13 6l6 6-6 6"/>',
    'vide'       => '<circle cx="12" cy="12" r="9"/><path d="M8 15s1.5-2 4-2 4 2 4 2"/><path d="M9 9h.01M15 9h.01"/>',
  );
  return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
    .$icones[$nom].'</svg>';
}

// Haut de page commun : <head>, barre de navigation, début du contenu
function afficherEntete($titre, $actif = '', $favicon = 'agora.ico'){
  $liens = array(
    'congres'   => array('congres.php', 'Congrès'),
    'activites' => array('activites.php', 'Activités'),
  );
  echo '<!DOCTYPE html>';
  echo '<html lang="fr" dir="ltr">';
  echo '<head>';
  echo '<meta charset="utf-8">';
  echo '<meta name="viewport" content="width=device-width, initial-scale=1">';
  echo '<link rel="shortcut icon" href="'.e($favicon).'" type="image/x-icon"/>';
  echo '<link rel="stylesheet" href="style.css">';
  echo '<title>'.e($titre).'</title>';
  echo '</head>';
  echo '<body>';
  echo '<header class="topbar"><div class="topbar-inner">';
  echo '<a class="brand" href="index.php"><span class="brand-mark">'.icone('logo').'</span>agora</a>';
  echo '<nav class="nav">';
  foreach($liens as $cle => $lien){
    $classe = ($cle == $actif) ? ' class="active"' : '';
    echo '<a href="'.$lien[0].'"'.$classe.'>'.$lien[1].'</a>';
  }
  echo '</nav>';
  echo '</div></header>';
  echo '<main class="page">';
}

// Bas de page commun
function afficherPied(){
  echo '</main>';
  echo '<footer class="footer"><span class="hand">agora</span> · les congrès et leurs activités</footer>';
  echo '</body>';
  echo '</html>';
}

// Message affiché quand une liste est vide
function afficherVide($titre, $texte){
  echo '<div class="empty">';
  echo '<div class="empty-icon">'.icone('vide').'</div>';
  echo '<div class="empty-title">'.e($titre).'</div>';
  echo '<div>'.e($texte).'</div>';
  echo '</div>';
}

// Date de la base (AAAA-MM-JJ) écrite en français : 12 mars 2024
function formaterDate($date){
  $mois = array(1 => 'janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin',
                'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.');
  $t = strtotime((string) $date);
  if($t === false){
    return e($date);
  }
  return date('j', $t).' '.$mois[(int) date('n', $t)].' '.date('Y', $t);
}

// Prix écrit à la française : 1 250,00 €
function formaterPrix($prix){
  if(!is_numeric($prix)){
    return e($prix);
  }
  return number_format((float) $prix, 2, ',', ' ').' €';
}

function afficherCongres($congres){
  echo '<div class="table-wrap"><table class="table">';
  echo '<thead><tr><th>Code</th><th>Ville</th><th>Édition</th><th>Début</th><th>Fin</th><th></th></tr></thead><tbody>';
  foreach($congres as $c){
    echo '<tr>';
    echo '<td><span class="code">'.e($c['CODECONGRES']).'</span></td>';
    echo '<td><div class="person"><span class="avatar">'.icone('lieu').'</span>';
    echo '<span class="person-name">'.e($c['VILLECONGRES']).'</span></div></td>';
    echo '<td><span class="badge">n° '.e($c['NUMEDITIONCONGRES']).'</span></td>';
    echo '<td>'.formaterDate($c['DTDEBUTCONGRES']).'</td>';
    echo '<td>'.formaterDate($c['DTFINCONGRES']).'</td>';
    echo '<td class="actions"><a class="btn btn-soft btn-sm" href="activites.php" aria-label="Activités"><span class="btn-label">Activités</span> '.icone('fleche').'</a></td>';
    echo '</tr>';
  }
  echo '</tbody></table></div>';
}

function afficherActivites($activites){
  echo '<div class="table-wrap"><table class="table">';
  echo '<thead><tr><th>Activité</th><th class="num">Prix</th></tr></thead><tbody>';
  foreach($activites as $a){
    echo '<tr>';
    echo '<td><div class="person"><span class="avatar">'.icone('activites').'</span>';
    echo '<span class="person-name">'.e($a['NOMACTIVITE']).'</span></div></td>';
    echo '<td class="num"><span class="badge">'.formaterPrix($a['PRIXACTIVITE']).'</span></td>';
    echo '</tr>';
  }
  echo '</tbody></table></div>';
}
?>
