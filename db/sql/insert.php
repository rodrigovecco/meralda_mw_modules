<?php
/**
 * AN INSERT, AS AN OBJECT RATHER THAN A STRING.
 *
 * The sibling of `mwmod_mw_db_sql_query`. Unlike update and delete this one is not a clause tree — a
 * row is not a condition — so it holds its rows directly and renders columns once:
 *
 *   $insert=$tblman->new_insert();
 *   $insert->add_row(array("code" => "x", "user_id" => 7));
 *   $insert->add_row(array("code" => "y", "user_id" => 7));
 *   $id=$insert->execute();
 *
 * EVERY VALUE IS A PARAMETER. That is the entire reason this class exists: `tbl.php`'s
 * `generate_insert_sql()` spells values into the text and depends on `real_escape_string()`, which is
 * deprecated. Nothing here needs to escape anything.
 *
 * COLUMNS ARE DECIDED BY THE FIRST ROW and every later row must name exactly the same columns in the
 * same order. A mismatch is refused rather than repaired: filling a missing column with NULL would
 * write a row nobody asked for, and reordering would silently swap two values — both are the kind of
 * corruption that surfaces as "some records look wrong" weeks later.
 */
class mwmod_mw_db_sql_insert extends mwmod_mw_db_sql_abs{

	/** The table being written. */
	var $table=false;

	/** The last statement built, for a caller or a debug screen. Declared, not dynamic. */
	public $currentParameterizedQuery;

	private $rows=array();

	/** The column order, decided once by the first row. `false` until then. */
	private $columns=false;

	/**
	 * Columns to overwrite when the row already exists, or an empty array.
	 *
	 * THE VALUES HALF IS NOT REPEATED: `ON DUPLICATE KEY UPDATE `v` = VALUES(`v`)` refers to the
	 * value already supplied for this row, so the SET clause carries column NAMES and no data. That
	 * is what makes an upsert expressible in this builder at all — the alternative, spelling the
	 * values in a second time, is the string this framework is moving away from.
	 *
	 * @var string[]
	 */
	private $onDuplicate=array();

	/** Why the last execute() failed, or "" — the driver's own words where it had any. */
	private $error="";

	function __construct($table=false){
		if($table){
			$this->set_table($table);
		}
	}

	function set_table($table){
		$table=trim((string)$table);
		if($table===""){
			return false;
		}
		$this->table=$table;
		return $this->table;
	}

	function get_table(){
		return $this->table;
	}

	/**
	 * Add one row.
	 *
	 * @param  array $data column => value
	 * @return bool  false when the row is empty, unnamed, or names different columns
	 */
	function add_row($data){
		if(!is_array($data) || !$data){
			return false;
		}
		$row=array();
		foreach($data as $field=>$value){
			if(!is_string($field) || trim($field)===""){
				return false;
			}
			if(is_array($value) || is_object($value)){
				// A scalar column cannot hold either; binding one stores an empty value.
				return false;
			}
			$row[$field]=$value;
		}
		$columns=array_keys($row);
		if($this->columns===false){
			$this->columns=$columns;
		}elseif($columns!==$this->columns){
			// Same names, different order, counts as different: the placeholder list is positional.
			return false;
		}
		$this->rows[]=$row;
		return true;
	}

	function count_rows(){
		return sizeof($this->rows);
	}

	/**
	 * Make this an upsert: on a duplicate key, overwrite these columns.
	 *
	 * @param  array|string $columns one name, or a list
	 * @return int the number of columns accepted
	 */
	function on_duplicate_update($columns){
		$this->onDuplicate=array();
		if(!is_array($columns)){
			$columns=explode(",",(string)$columns);
		}
		foreach($columns as $c){
			$c=trim((string)$c);
			if($c!==""){
				$this->onDuplicate[]=$c;
			}
		}
		return sizeof($this->onDuplicate);
	}

	/** The upsert half, or "" when this is a plain insert. */
	function get_on_duplicate_sql(){
		if(!$this->onDuplicate){
			return "";
		}
		$lines=array();
		foreach($this->onDuplicate as $c){
			$id=$this->format_identifier($c);
			$lines[]=$id." = VALUES(".$id.")";
		}
		return " ON DUPLICATE KEY UPDATE ".implode(", ",$lines);
	}

	/** @return string[]|false the column order, or false before the first row */
	function get_columns(){
		return $this->columns;
	}

	/** True when there is a table and at least one acceptable row. */
	function is_ok(){
		return (bool)($this->get_table() && $this->rows && is_array($this->columns) && $this->columns);
	}

	function get_columns_sql(){
		$r=array();
		foreach((array)$this->columns as $c){
			$r[]=$this->format_identifier($c);
		}
		return implode(", ",$r);
	}

	/**
	 * The statement as text, for a log or a debug screen.
	 *
	 * @return string
	 */
	function get_sql(){
		$placeholders="(".implode(", ",array_fill(0,sizeof((array)$this->columns),"?")).")";
		$groups=array();
		foreach($this->rows as $row){
			$groups[]=$placeholders;
		}
		return " insert into ".$this->format_identifier($this->get_table())
			." (".$this->get_columns_sql().") values ".implode(", ",$groups)." "
			.$this->get_on_duplicate_sql();
	}

	/**
	 * The statement and its parameters, ready for the driver.
	 *
	 * THE PARAMETER ORDER IS THE ROW ORDER, then the column order inside each row. That is the order
	 * the placeholders appear in, and getting it wrong is how an insert writes one column's value
	 * into another, so it is stated here rather than left to be inferred.
	 *
	 * @return mwmod_mw_db_paramstatement_paramquery
	 */
	function get_parameterized_query(){
		$pq=new mwmod_mw_db_paramstatement_paramquery();
		$pq->sql="";
		$placeholders="(".implode(", ",array_fill(0,sizeof((array)$this->columns),"?")).")";
		$groups=array();
		foreach($this->rows as $row){
			$groups[]=$placeholders;
		}
		$pq->appendSQL(" insert into ".$this->format_identifier($this->get_table())
			." (".$this->get_columns_sql().") values ".implode(", ",$groups)." ");
		$pq->appendSQL($this->get_on_duplicate_sql());
		foreach($this->rows as $row){
			foreach((array)$this->columns as $c){
				$pq->addParam($row[$c]);
			}
		}
		$this->currentParameterizedQuery=$pq;
		return $pq;
	}

	/**
	 * Run it.
	 *
	 * @return int|false the new row's id, or false and `get_error()` says why
	 */
	function execute(){
		$this->error="";
		if(!$this->is_ok()){
			$this->error="no table or no rows";
			return false;
		}
		if(!$dbman=$this->get_dbman()){
			$this->error="no dbman";
			return false;
		}
		if(!$dbman->useAlwaysParameterizedMode()){
			$dbman->require_parameterized_mode("insert into ".$this->get_table());
		}
		/*
		 * `insert()` rather than `query()`: it is the driver's own door for a write and it is what
		 * answers the id. It accepts a parameterized statement — it hands its argument to query().
		 */
		$id=$dbman->insert($this->get_parameterized_query());
		if($id===false || $id===null){
			$this->error=$this->read_driver_error($dbman);
			return false;
		}
		/*
		 * A driver answers `true` when the row went in but there is no auto-increment id to report —
		 * a table with a natural key, or an INSERT that specified one. That is a success with nothing
		 * to return, so it is reported as 0: the statement worked and there is no id.
		 */
		if($id===true){
			return 0;
		}
		return (int)$id;
	}

	/** @return string */
	function get_error(){
		return $this->error;
	}

	/** The driver keeps its own reason; it is worth reading rather than inventing one. */
	function read_driver_error($dbman){
		if(isset($dbman->lastException) && is_object($dbman->lastException)){
			return (string)$dbman->lastException->getMessage();
		}
		if(method_exists($dbman,"get_error") && ($e=$dbman->get_error())){
			return (string)$e;
		}
		return "the statement failed and the driver gave no reason";
	}

	function get_debug_data(){
		$r=array();
		$r["class"]=get_class($this);
		$r["sql"]=$this->get_sql();
		$r["rows"]=$this->count_rows();
		$r["columns"]=$this->columns;
		$r["error"]=$this->error;
		return $r;
	}

}
?>
