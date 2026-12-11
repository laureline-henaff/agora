<?php
  include_once("fonctions.php");
  afficherEntete("Activités", "activites", "activites.ico");
?>
      <div class="page-header">
        <div>
          <span class="eyebrow">À découvrir</span>
          <h1 class="page-title">Les activités</h1>
          <p class="page-subtitle">Les activités proposées par les congrès, triées par prix croissant.</p>
        </div>
      </div>

      <div class="card">
      <?php
        // connexion
        include_once("utils.php");
        $connexion = connect();

        if($connexion){
          // Faire la requête SQL
          $sql = "SELECT DISTINCT activites.CODEACTIVITE, activites.NOMACTIVITE, activites.PRIXACTIVITE
          FROM congres, proposer, activites
          WHERE activites.CODEACTIVITE = proposer.CODEACTIVITE
            AND proposer.CODECONGRES = congres.CODECONGRES
            ORDER BY activites.PRIXACTIVITE";

          // Interroger la BDD
          $activites = query($connexion, $sql);

          // Afficher le résultat
          if($activites){
            afficherActivites($activites);
          }
          else{
            afficherVide("Aucune activité", "Aucun congrès ne propose d'activité pour le moment.");
          }
        }

          if(isset($_POST['congres'])){
            $activite = $_POST['congres'];
            $sql = "SELECT NOMACTIVITE, PRIXACTIVITE FROM activites, congres, proposer
            WHERE activites.CODEACTIVITE = proposer.CODEACTIVITE
            AND proposer.CODECONGRES = congres.CODECONGRES";
            $activite = query($connexion, $sql);
            if($activite){
              afficherActivites($activite);
            }
          }
          // Déconnexion
          disconnect($connexion);
      ?>
      </div>
<?php afficherPied(); ?>
