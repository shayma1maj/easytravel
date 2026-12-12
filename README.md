# EasyTravel (Symfony)

Web app for a travel agency, made as a team project at ESPRIM in 2026. **My part was the forum**, a small social network where travelers share photos from their trips, react to posts and leave comments.

I also built a desktop version of the same forum with JavaFX: [travel-forum-javafx](https://github.com/shayma1maj/travel-forum-javafx).

## Features

- Posts with a photo and a description (create, edit, delete)
- Likes and emoji reactions without reloading the page
- Comments under each post
- Register, login and a profile page
- Suggestions to help write a post description or a comment
- Admin area: statistics, and moderation of posts, comments and users

## How it works

The app follows the MVC structure of Symfony:

- **Controllers** receive the request, call the database and choose the template. The forum logic is in `ForumController`, login and registration in `SecurityController`, and the admin pages in `AdminController`.
- **Twig templates** only display the data, there is no logic in them.
- **Doctrine** maps the PHP classes to MySQL tables, so I don't write SQL by hand.

Reactions use AJAX: the browser sends the reaction to the server in the background, and only the reactions on that post are updated on the page. That's why liking a post doesn't reload everything.

## Database

Four entities: `User`, `Post`, `Comment` and `Reaction`. A post has many comments and many reactions. I used `orphanRemoval`, so when a post is deleted its comments and reactions are deleted with it and nothing is left pointing to a post that doesn't exist.

## Installation

```bash
composer install
# configure DATABASE_URL in .env.local
php bin/console doctrine:database:create
php bin/console doctrine:migrations:migrate
symfony serve
```

Then open http://127.0.0.1:8000/forum

Built with PHP 8.1 or newer, Symfony 6.4, Twig, Doctrine ORM and MySQL.

## What I learned

Doing the same module twice, first in Java and then in Symfony, showed me the difference very clearly. In JavaFX I wrote every SQL query myself in a DAO class. Here Doctrine handles the database and the relations, and Twig keeps the HTML separate from the logic.
