<?php

namespace App\Okofen\Exceptions;

/** Lecture refusée : on est en mode « cache seul » (rendu de page qui ne doit pas attendre la chaudière). */
class BoilerOffline extends BoilerException {}
