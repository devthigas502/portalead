<?php

require "core/router.php";

$routes = new Router();

$routes->get("/login", "login:index");
$routes->get("/admin", "admin:index");

$routes->post("/login/{id}", "login:auth");

$routes->run();