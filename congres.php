<?php
  include_once("fonctions.php");
  afficherEntete("Liste des congrès", "congres");
?>
      <div class="page-header">
        <div>
          <span class="eyebrow">Programme</span>
          <h1 class="page-title">Liste des congrès</h1>
          <p class="page-subtitle">Chaque congrès, sa ville, son édition et ses dates.</p>
        </div>
      </div>

      <div class="card">
      <?php
      // Connexion
      include_once("utils.php");
      $connexion = connect();

        if($connexion){
          // Faire la requête SQL
          $sql = "SELECT CODECONGRES, VILLECONGRES, NUMEDITIONCONGRES, DTDEBUTCONGRES,
          DTFINCONGRES FROM congres";

          // Interroger la BDD
          $congres = query($connexion, $sql);

          // Afficher le résultat
          if($congres){
              afficherCongres($congres);
            }
          else{
            afficherVide("Aucun congrès", "La liste des congrès est vide pour le moment.");
          }
          }

        // Déconnexion
        disconnect($connexion);
      ?>
      </div>
<?php afficherPied(); ?>
