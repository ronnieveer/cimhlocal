<?php

shell_exec('mysql -u root -e "DROP DATABASE IF EXISTS cimhdb1; CREATE DATABASE cimhdb1" 2>&1');
echo "Database reset.\n";
