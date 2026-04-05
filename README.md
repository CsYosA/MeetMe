# App Rencontre

## Description

**App Rencontre** est une application web de rencontres développée avec Symfony.
Elle permet de créer un compte, compléter un profil, rechercher d'autres profils, discuter avec ses matchs et gérer la modération.
Cette documentation explique comment installer l'application en **local** sur un ordinateur.

## Pré-requis

Avant de commencer, il faut installer :

- PHP 8.2 ou plus
- Composer
- MySQL
- Git
- Symfony CLI

Le projet utilise Symfony 7.4 et Doctrine.
Il n'y a pas d'outil front séparé à installer pour démarrer l'application.
Il faut aussi pouvoir utiliser un terminal et avoir accès à une base MySQL locale.

## Installation

### 1. Cloner le projet

```bash
git clone https://gitlab.univ-lorraine.fr/ayata3u/ppil.git
cd ppil
```

### 2. Installer les dépendances PHP

```bash
composer install
```

### 3. Vérifier la configuration locale

Le projet contient déjà un fichier `.env`.
Ce fichier contient des valeurs locales par défaut pour le développement.
Vous pouvez les garder si elles correspondent à votre machine, ou les modifier directement.

### 4. Vérifier les paramètres de la base de données

Ouvrez le fichier `.env` et vérifiez les valeurs suivantes :

```env
DATABASE_URL="mysql://root@127.0.0.1:3306/App_Rencontre?serverVersion=8.0.32&charset=utf8mb4"
```



Si votre base locale n'utilise pas ces valeurs, adaptez-les dans `.env`.
L'élément le plus important est `DATABASE_URL`, qui contient l'adresse de votre base MySQL locale.

Exemple :

```env
DATABASE_URL="mysql://root@127.0.0.1:3306/App_Rencontre?serverVersion=8.0.32&charset=utf8mb4"
```

Dans cette ligne, vous pouvez être amené à modifier :

- `root` : c'est le nom d'utilisateur MySQL
- `127.0.0.1` : c'est l'adresse de votre base locale
- `3306` : c'est le port MySQL
- `App_Rencontre` : c'est le nom de la base de données
- `8.0.32` : c'est la version de votre serveur MySQL

Si votre utilisateur MySQL a un mot de passe, la ligne devient par exemple :

```env
DATABASE_URL="mysql://root:motdepasse@127.0.0.1:3306/App_Rencontre?serverVersion=8.0.32&charset=utf8mb4"
```

Si votre base locale s'appelle autrement, remplacez simplement `App_Rencontre` par le bon nom.

### 5. Créer la base de données

```bash
php bin/console doctrine:database:create
```

Si cette commande échoue, créez la base manuellement dans phpMyAdmin ou MySQL Workbench, puis gardez le même nom dans la configuration.

### 6. Créer le schéma de la base

Il faut créer le schéma directement à partir des entités :

```bash
php bin/console doctrine:schema:update --force
```

### 7. Charger les données de départ pour centres d'intérêts

Pour avoir les champs et données nécessaires dans l'application lancez :

```bash
php bin/console doctrine:fixtures:load
```

### 8. Démarrer l'application

Commande recommandée si Symfony CLI est installé :

```bash
symfony server:start
```

### 9. Ouvrir l'application

Dans votre navigateur, ouvrez :

```text
http://127.0.0.1:8000
```

## Résumé des commandes

```bash
git clone https://gitlab.univ-lorraine.fr/ayata3u/ppil.git
cd ppil
composer install
php bin/console doctrine:database:create
php bin/console doctrine:schema:update --force
php bin/console doctrine:fixtures:load
symfony server:start
```
## Lien du site en ligne 


**https://meetme.byethost13.com/App_Rencontre/public/**

