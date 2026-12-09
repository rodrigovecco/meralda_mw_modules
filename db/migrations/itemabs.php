<?php
/**
 * Base class for a single PHP-defined database migration item.
 *
 * A migration item extends this class and implements get_description(),
 * check() and apply(). Items are declared by a module handler (see
 * mwmod_mw_db_migrations_moduleabs) as plain "new" instances — no autoloader
 * registration, prefix or path configuration is required.
 *
 * Items are applied in the order they are declared by the handler. Any number
 * in the class/file name is only a human-readable reference and is not used by
 * the manager.
 */
abstract class mwmod_mw_db_migrations_itemabs extends mw_apsubbaseobj {

	/** @var mwmod_mw_db_migrations_man */
	private $_migMan;
	/** @var string */
	private $_migModule;

	final function set_migration_man($man) {
		$this->_migMan = $man;
	}

	final function set_migration_module($code) {
		$this->_migModule = $code;
	}

	/** @return mwmod_mw_db_migrations_man */
	final function get_migration_man() {
		return $this->_migMan;
	}

	final function get_migration_module() {
		return $this->_migModule;
	}

	/** Short human-readable description shown in the migrations UI. */
	abstract function get_description();

	/**
	 * Whether this migration still needs to be applied.
	 * Return true when the change is missing, false when already applied.
	 */
	abstract function check();

	/**
	 * Apply the change. Return an array:
	 *   ["ok" => bool, "error" => string|null, "warnings" => string[]]
	 * A truthy scalar is also accepted as shorthand for ["ok" => true].
	 */
	abstract function apply();

	// -------------------------------------------------------------------------
	// DB helpers
	// -------------------------------------------------------------------------

	/** @return mixed DB manager (mwmod_mw_db_mysqli_dbman) or false. */
	final protected function db() {
		return $this->mainap->get_submanager("db");
	}

	/**
	 * Run one or more raw SQL statements (split on ";") against the DB.
	 * @return array [ "ok" => bool, "error" => string|null, "warnings" => string[] ]
	 */
	final protected function run_sql($sql) {
		if (!$db = $this->db()) {
			return ["ok" => false, "error" => "DB manager not available", "warnings" => []];
		}
		$man   = $this->get_migration_man();
		$stmts = $man ? $man->parseSqlStatements($sql) : $this->_splitStatements($sql);
		foreach ($stmts as $stmt) {
			if ($db->query($stmt) === false) {
				return ["ok" => false, "error" => $db->get_error(), "warnings" => []];
			}
		}
		return ["ok" => true, "warnings" => []];
	}

	/**
	 * Whether a run_sql() result reports a FAILURE.
	 *
	 * ─────────────────────────────────────────────────────────────────────────────
	 * WHY THIS METHOD EXISTS, AND WHY THE OBVIOUS CHECK IS WRONG
	 * ─────────────────────────────────────────────────────────────────────────────
	 * `run_sql()` returns an ARRAY, and an array is always truthy in PHP — an empty one
	 * included. So this reads as a failure check and never fires:
	 *
	 *     $ok = $this->run_sql("CREATE TABLE ...");
	 *     if (!$ok) { return false; }        // DEAD CODE, whatever happened
	 *
	 * The statement fails, the guard is skipped, the migration carries on to its next
	 * statement, and if THAT one succeeds the migration reports success and the version
	 * is recorded. The schema is left half-built and marked as done, which is the worst
	 * shape of failure there is: the damage is invisible, and re-running is refused
	 * because the migration is already recorded as applied.
	 *
	 * It is not a hypothetical. Every migration item written in this module before
	 * 2026-10-16 had this shape — thirty-five guards that could not fire — because the
	 * array return is what the framework documents and a boolean check is what it looks
	 * like from the outside.
	 *
	 * The reading here is IDENTICAL to the runner's own, deliberately: it is what
	 * `mwmod_mw_db_migrations_man::_applyPhpMigration()` does with what `apply()` returns
	 * (`!empty($r["ok"])`, with a scalar understood as shorthand). One rule, one reader —
	 * a helper that disagreed with the runner would let a migration report success while
	 * the runner recorded a failure, or the reverse.
	 *
	 * @param  mixed $result  what run_sql() or apply() returned
	 * @return bool
	 */
	final protected function sql_failed($result) {
		if (is_array($result)) {
			return empty($result["ok"]);
		}
		return !$result;
	}

	/**
	 * The sentence to show for a failed run_sql(), or "" when it succeeded.
	 *
	 * For the rare caller that has to compose its own failure instead of passing the
	 * result straight through. The result already carries the driver's message, so an
	 * operator reads "Unknown column 'x' in 'field list'" rather than "Migration failed".
	 *
	 * @param  mixed $result
	 * @return string
	 */
	final protected function sql_error($result) {
		if (is_array($result)) {
			return isset($result["error"]) ? (string) $result["error"] : "";
		}
		return "";
	}

	/** Execute a single SQL query and return the result resource (or false). */
	final protected function query($sql) {
		if (!$db = $this->db()) {
			return false;
		}
		return $db->query($sql);
	}

	/** Fetch one row as an associative array (or false if none). */
	final protected function fetch_assoc($query) {
		if (!$db = $this->db()) {
			return false;
		}
		return $db->fetch_assoc($query);
	}

	/** True if the table exists. */
	final protected function table_exists($table) {
		return $this->_objectExists("SHOW TABLES LIKE '" . $this->_like_pattern($table) . "'");
	}

	/** True if the column exists on the table. */
	final protected function column_exists($table, $column) {
		return $this->_objectExists(
			"SHOW COLUMNS FROM `" . $this->_schema_name($table) . "` LIKE '" . $this->_like_pattern($column) . "'"
		);
	}

	/** True if the index exists on the table. */
	final protected function index_exists($table, $index) {
		return $this->_objectExists(
			"SHOW INDEX FROM `" . $this->_schema_name($table) . "` WHERE Key_name = '" . $this->_schema_name($index) . "'"
		);
	}

	private function _objectExists($sql) {
		if (!$db = $this->db()) {
			return false;
		}
		$q = $db->query($sql);
		if (!$q) {
			return false;
		}
		return (bool)$db->fetch_array($q);
	}

	/**
	 * A schema name — table, column, index — CHECKED rather than escaped.
	 *
	 * THE OLD TODO ASKED FOR THE DBMAN HERE, and the answer is that the dbman cannot help: MySQL
	 * accepts no placeholder in `SHOW TABLES LIKE ?` and none inside a backtick-quoted identifier, so
	 * there is nothing to parameterize and nothing for an escaping routine to protect — the value is
	 * already delimited by quotes this class writes.
	 *
	 * WHAT WAS ACTUALLY WRONG. Every caller passes a name this class declared itself
	 * (`table_exists("mm_lesson_progress")`), so a name outside `[A-Za-z0-9_]` is a programming
	 * error and not something to escape around. `real_escape_string()` would happily turn
	 * `mm_lesson's` into a syntactically valid statement asking about the wrong table, and the
	 * `addslashes()` fallback is not MySQL escaping at all — it does not know the connection
	 * charset, which is the entire reason the server-side routine exists. Checking turns that silent
	 * wrong answer into a refusal, and a refusal makes the existence test answer false, which is what
	 * makes a migration fail visibly instead of quietly skipping its DDL.
	 *
	 * @param  mixed $txt
	 * @return string the name, or "" when it is not a legal schema name
	 */
	private function _schema_name($txt) {
		$txt = (string) $txt;
		if ($txt !== "" && preg_match('/^[A-Za-z0-9_]+$/', $txt)) {
			return $txt;
		}
		error_log("mm::migrations refused a schema name: " . $txt);
		return "";
	}

	/**
	 * A schema name as a LIKE pattern.
	 *
	 * `SHOW TABLES LIKE` and `SHOW COLUMNS ... LIKE` are PATTERN matches, and `_` is the wildcard for
	 * one character — every table in this project has at least one in its name, so
	 * `mm_lesson_progress` unescaped also matches `mmXlessonXprogress`. MySQL keeps the backslash of
	 * `\_` and `\%` inside a string literal precisely so they can reach LIKE as escapes.
	 *
	 * A SEPARATE WRAPPER FROM _schema_name() BECAUSE THE CONTEXTS DIFFER: a backslash inside
	 * backticks is not an escape character, so the identifier position must NOT receive this, and
	 * `Key_name = '...'` is an equality where `_` is literal again.
	 *
	 * @param  mixed $txt
	 * @return string
	 */
	private function _like_pattern($txt) {
		if ($txt = $this->_schema_name($txt)) {
			return str_replace(array("_", "%"), array("\\_", "\\%"), $txt);
		}
		return "";
	}

	private function _splitStatements($sql) {
		$parts = preg_split('/;\s*/', $sql);
		return array_values(array_filter(array_map('trim', $parts), 'strlen'));
	}

}
