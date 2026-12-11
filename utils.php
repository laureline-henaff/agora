<?php
  // Données de connexion : variables d'environnement AGORA_DB_*,
  // sinon valeurs par défaut (serveur local)
  function dbConfig(){
    $valeur = function($nom, $defaut){
      $v = getenv($nom);
      return ($v === false) ? $defaut : $v;
    };
    return array(
      'serveur'     => $valeur('AGORA_DB_HOST', 'localhost'),
      'port'        => $valeur('AGORA_DB_PORT', '3306'),
      'bdd'         => $valeur('AGORA_DB_NAME', 'agora'),
      'identifiant' => $valeur('AGORA_DB_USER', 'root'),
      'password'    => $valeur('AGORA_DB_PASSWORD', 'root'),
    );
  }

  // Connexion en PDO
  function connect(){
    $config = dbConfig();

    // Connexion
    $connexion = null;
    try{
      $connexion = new PDO("mysql:host=".$config['serveur'].";port=".$config['port'].";dbname=".$config['bdd'],
                           $config['identifiant'], $config['password']);
      $connexion->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }
    catch(PDOException $e){
        echo 'Echec de connexion'.$e->getMessage();
    }
    return $connexion;
  }

  // Déconnexion
  function disconnect($connexion){
    $connexion = null;
  }

  // Requête sans résultat
  function execute(){
    $connexion->exec($sql);
  }

  // Requête avec résultat
  function query($connexion, $sql){
    $result = null;
    try{
      // Protection contre l'injection SQL
      $statement = $connexion->prepare($sql);

      // Executer la requête
      $statement->execute();

      // Récupération du résultat
      $result = $statement->fetchAll();
    }
    catch (PDOException $e){
      echo "Echec de requête ".$e->getMessage();
    }

    return $result;
  }
?>
