<?php
  include_once("fonctions.php");
  afficherEntete("agora");
?>
      <section class="hero">
        <span class="eyebrow">Bienvenue</span>
        <h1 class="page-title">agora</h1>
        <p class="page-subtitle">Les congrès à venir et les activités qu'ils proposent, réunis au même endroit.</p>
      </section>

      <div class="tiles">
        <a class="tile" href="congres.php">
          <span class="tile-icon"><?php echo icone('congres'); ?></span>
          <span class="tile-title">Liste des congrès</span>
          <span class="tile-text">Ville, édition et dates de chaque congrès.</span>
          <span class="tile-link">Voir les congrès →</span>
        </a>
        <a class="tile" href="activites.php">
          <span class="tile-icon"><?php echo icone('activites'); ?></span>
          <span class="tile-title">Activités</span>
          <span class="tile-text">Les activités proposées par les congrès, de la moins chère à la plus chère.</span>
          <span class="tile-link">Voir les activités →</span>
        </a>
      </div>
<?php afficherPied(); ?>
