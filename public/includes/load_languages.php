<?php
// Blacknova Traders - A web-based massively multiplayer space combat and trading game
// Copyright (C) 2001-2012 Ron Harwood and the BNT development team
//
//  This program is free software: you can redistribute it and/or modify
//  it under the terms of the GNU Affero General Public License as
//  published by the Free Software Foundation, either version 3 of the
//  License, or (at your option) any later version.
//
//  This program is distributed in the hope that it will be useful,
//  but WITHOUT ANY WARRANTY; without even the implied warranty of
//  MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
//  GNU Affero General Public License for more details.
//
//  You should have received a copy of the GNU Affero General Public License
//  along with this program.  If not, see <http://www.gnu.org/licenses/>.
//
// File: includes/load_languages.php

if (preg_match("/getLanguageVars.php/i", $_SERVER['PHP_SELF'])) {
      echo "You can not access this file directly!";
      die();
}

function bnt_ensure_language_indexes($db): void
{
    static $checked = false;
    if ($checked || is_null($db)) {
        return;
    }

    $checked = true;

    $tableName = $db->prefix . "languages";
    $indexResult = $db->Execute(
        "SELECT INDEX_NAME
           FROM information_schema.STATISTICS
          WHERE TABLE_SCHEMA = DATABASE()
            AND TABLE_NAME = ?",
        array($tableName)
    );

    $existing = array();
    if ($indexResult) {
        while (!$indexResult->EOF) {
            $existing[(string) $indexResult->fields['INDEX_NAME']] = true;
            $indexResult->MoveNext();
        }
    }

    if (!isset($existing['idx_languages_language_category'])) {
        $db->Execute(
            "ALTER TABLE {$tableName} ADD INDEX idx_languages_language_category (language, category)"
        );
    }

    if (!isset($existing['idx_languages_language_name'])) {
        $db->Execute(
            "ALTER TABLE {$tableName} ADD INDEX idx_languages_language_name (language, name)"
        );
    }
}

function load_languages ($db = NULL, $language = NULL, $categories = NULL, &$langvars = NULL, $db_logging = null)
{
    // Check if all supplied args are valid, if not return false.
    if (is_null($db) || is_null($language) || !is_array($categories))
    {
        return false;
    }

    bnt_ensure_language_indexes($db);

    // Populate the $langvars array
    foreach ($categories as $category)
    {
        $rows = bnt_cache_remember(
            bnt_cache_key('lang-category', array($db->prefix, $language, $category)),
            7200,
            function () use ($db, $category, $language, $db_logging) {
                $result = $db->Execute(
                    "SELECT name, value FROM {$db->prefix}languages WHERE category=? AND language=?;",
                    array($category, $language)
                );
                db_op_result($db, $result, __LINE__, __FILE__, $db_logging);

                $rows = array();
                while ($result && !$result->EOF) {
                    $rows[] = $result->fields;
                    $result->MoveNext();
                }

                return $rows;
            }
        );

        foreach ($rows as $row)
        {
            $name = $row['name'];
            $GLOBALS[$name] = $row['value'];
            $langvars[$row['name']] = $row['value'];
        }
    }

    return true; // Results were added into array, signal that we were successful.
}
?>
