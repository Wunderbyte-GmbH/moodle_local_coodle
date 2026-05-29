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

namespace local_coodle;

use stdClass;

/**
 * Class todo.
 * @package local_coodle
 * @author Thomas Winkler
 * @copyright 2022 Wunderbyte GmbH
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class todo {
    /** @var int User ID. */
    public $userid;
    /** @var int Advisor ID. */
    public $advisorid;
    /** @var string Todo text. */
    public $text;
    /** @var int Time created. */
    public $timecreated;
    /** @var int Time modified. */
    public $timemodified;

    /** @var stdClass Todo data object. */
    protected $todo;

    /**
     * Constructor.
     *
     * @param stdClass|null $data Todo data.
     */
    public function __construct($data = null) {
        global $USER;
        if (empty($data)) {
            return;
        }
        $tododata = new stdClass();
        $tododata->userid = $data->clientid;
        $tododata->advisorid = $USER->id;
        $tododata->timecreated = time();
        $tododata->timemodified = time();
        $tododata->deleted = 0;
        $tododata->text = $data->text;
        $tododata->usertodo = $data->usertodo;
        $this->todo = $tododata;
    }

    /**
     * Get the todo data object.
     *
     * @return stdClass
     */
    public function get_todo_object() {
        return $this->todo;
    }

    /**
     * Load todo list for a given advisor.
     *
     * @param int $advisorid Advisor ID.
     * @return array
     */
    public function load_todolist($advisorid) {
        global $DB;
        $sql = "SELECT t.*, u.firstname, u.lastname FROM {local_coodle_todos} t
        JOIN {user} u ON u.id = t.userid
        WHERE t.advisorid = $advisorid";
        $todolist = $DB->get_records_sql($sql);
        return array_values($todolist);
    }

    /**
     * Load todo list by user ID.
     *
     * @param int $userid User ID.
     * @param int $status Optional status filter.
     * @return array
     */
    public function load_todolist_by_userid(int $userid, int $status = 0) {
        global $DB;
        $sql = "SELECT t.*, u.firstname, u.lastname  FROM {local_coodle_todos} t
        JOIN {user} u ON u.id = t.userid
        WHERE t.userid = $userid";
        if ($status != 0) {
            $sql .= " AND t.usertodo = 1";
        }
        $todos = $DB->get_records_sql($sql);
        $todolist['open'] = [];
        $todolist['done'] = [];

        foreach ($todos as $todo) {
            if ($todo->deleted == 1) {
                $todo->del = 1;
                $todolist['done'][] = $todo;
            } else {
                $todo->del = 0;
                $todolist['open'][] = $todo;
            }
        }
        return $todolist;
    }

    /**
     * Load todo list for an advisor view.
     *
     * @param int $userid User ID.
     * @param int $status Optional status filter.
     * @return array
     */
    public function load_todolist_for_advisor(int $userid, int $status = 0) {
        global $DB;
        $sql = "SELECT t.*, u.firstname, u.lastname  FROM {local_coodle_todos} t
        JOIN {user} u ON u.id = t.userid
        WHERE t.userid = $userid";
        if ($status != 0) {
            $sql .= " AND t.usertodo = 0";
        }
        $todos = $DB->get_records_sql($sql);
        $todolist['open'] = [];
        $todolist['done'] = [];

        foreach ($todos as $todo) {
            if ($todo->deleted == 1) {
                $todo->del = 1;
                $todolist['done'][] = $todo;
            } else {
                $todo->del = 0;
                $todolist['open'][] = $todo;
            }
        }
        return $todolist;
    }


    /**
     * Creates a course with the name of the advisor
     *
     * @return int
     */
    public function add_todo() {
        global $DB;
        $todoid = $DB->insert_record('local_coodle_todos', $this->todo, true);
        return $todoid;
    }

    /**
     * Gets all coodle users (clients) with user data from MOODLE user table
     *
     * @return array
     */
    public static function delete_todo(int $todoid) {
        global $DB, $USER;
        if (!$DB->record_exists('local_coodle_advisor', ['userid' => $USER->id])) {
            return;
        }
        $conditons = ['id' => $todoid];

        $DB->delete_records('local_coodle_todos', $conditons);
    }

    /**
     * Prepares date for mustache template
     *
     * @return stdClass
     */
    public static function set_todo_status(int $todoid, int $status) {
        global $DB;

        $params = [
            'deleted' => $status,
            'id' => $todoid,
        ];
        $DB->update_record('local_coodle_todos', $params);
        unset($params['deleted']);
        return $DB->get_record('local_coodle_todos', $params);
    }

    /**
     * Set the usertodo flag for a todo item.
     *
     * @param int $todoid Todo ID.
     * @param int $usertodo Usertodo flag value.
     * @return stdClass
     */
    public static function set_todo_usertodo(int $todoid, int $usertodo) {
        global $DB;

        $params = [
            'usertodo' => $usertodo,
            'id' => $todoid,
        ];
        $DB->update_record('local_coodle_todos', $params);
        unset($params['deleted']);
        return $DB->get_record('local_coodle_todos', $params);
    }
}
