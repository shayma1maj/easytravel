# EasyTravel (Symfony)

Web app for a travel agency, a team project made at ESPRIM in 2026. My part was the **forum**: users share photos from their trips, react to posts and comment.

I also made a desktop version of the same forum with JavaFX: [travel-forum-javafx](https://github.com/shayma1maj/travel-forum-javafx)

### Features

* Posts with a photo and a description (create, edit, delete)
* Likes and emoji reactions, sent with AJAX so the page doesn't reload
* Comments
* Register, login and a profile page
* Suggestions to help write a post description or a comment
* Admin area: stats, moderation of posts, comments and users

### Stack

PHP 8.1 or newer, Symfony 6.4, Twig, Doctrine ORM, MySQL.

Entities: `User`, `Post`, `Comment`, `Reaction`. Comments and reactions are removed automatically when their post is deleted (orphanRemoval).

### Installation

```bash
composer install
# configure DATABASE_URL in .env.local
php bin/console doctrine:database:create
php bin/console doctrine:migrations:migrate
symfony serve
```

Then go to http://127.0.0.1:8000/forum

### What I learned

Doing the same module twice (Java desktop, then Symfony) made the difference between the two approaches very clear: in JavaFX I wrote the SQL myself in a DAO, here Doctrine handles the database and the relations, and Twig separates the HTML from the logic.
