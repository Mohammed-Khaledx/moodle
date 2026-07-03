<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Version details for the message_sails plugin.
 *
 * @package    message_sails
 * @copyright  2026 Sails Plugin
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$plugin->version   = 2026061600;        // YYYYMMDDXX format
$plugin->requires  = 2025060100;        // Moodle 5.1+ (June 2025)
$plugin->component = 'message_sails';   // Must match folder path: message/output/sails
$plugin->maturity  = MATURITY_ALPHA;   // Development stage
$plugin->release   = '0.1.0';           // Human-readable version
