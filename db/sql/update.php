<?php
/**
 * AN UPDATE, AS AN OBJECT RATHER THAN A STRING.
 *
 * The sibling of `mwmod_mw_db_sql_query`, and it exists for the reason that class does: a statement
 * assembled by concatenation is a statement whose values came from somewhere the builder cannot see.
 * Here every value is a parameter, the driver binds it, and nothing in this file has to quote anything.
 *
 *   $update=$tblman->new_update();
 *   $update->set->set_values(array("is_locked" => 0, "updated_at" => $now));
 *   $update->where->add_where_crit("id", $courseId);
 *   $rows=$update->execute();
 *
 * THE UNPARAMETERIZED MODE IS REFUSED, not degraded into. There is no safe fallback: a statement with
 * the values spelled in either escapes correctly — the deprecated `real_escape_string()` path — or
 * corrupts data. `execute()` therefore asks the driver whether it can bind and refuses to run when it
 * cannot, through `require_parameterized_mode()`.
 *
 * AN UPDATE WITHOUT A SET CLAUSE IS NOT A STATEMENT, so `is_ok()` demands one. That is not the same
 * as demanding a WHERE — an update of every row is a legitimate, if alarming, operation, and the
 * caller who wants it writes no criterion. `mwmod_mw_db_sql_delete` makes the opposite call for the
 * opposite reason; see its note.
 */
class mwmod_mw_db_sql_update extends mwmod_mw_db_sql_abs{

	/** The table being written. */
	var $table=false;

	/** The last statement built, for a caller or a debug screen. Declared, not dynamic. */
	public $currentParameterizedQuery;

	private $set;
	private $where;
	private $order;
	private $limit;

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

	/** True when there is a table and at least one assignment. */
	function is_ok(){
		return (bool)($this->get_table() && $this->__get_priv_set()->count_items()>0);
	}

	/** @return mwmod_mw_db_sql_set the assignments */
	final function __get_priv_set(){
		if(!isset($this->set)){
			$this->set=new mwmod_mw_db_sql_set($this);
		}
		return $this->set;
	}

	/** @return mwmod_mw_db_sql_where the criteria */
	final function __get_priv_where(){
		if(!isset($this->where)){
			$this->where=new mwmod_mw_db_sql_where($this);
		}
		return $this->where;
	}

	/** @return mwmod_mw_db_sql_order ORDER BY — MySQL allows it in an update */
	final function __get_priv_order(){
		if(!isset($this->order)){
			$this->order=new mwmod_mw_db_sql_order($this);
		}
		return $this->order;
	}

	/** @return mwmod_mw_db_sql_limit LIMIT — MySQL allows it in an update */
	final function __get_priv_limit(){
		if(!isset($this->limit)){
			$this->limit=new mwmod_mw_db_sql_limit($this);
		}
		return $this->limit;
	}

	function get_parts(){
		return array(
			$this->__get_priv_set(),
			$this->__get_priv_where(),
			$this->__get_priv_order(),
			$this->__get_priv_limit(),
		);
	}

	/**
	 * The statement as text, for a log or a debug screen.
	 *
	 * IT IS NOT EXECUTABLE AND IS NOT MEANT TO BE: the assignments render as `?`. `execute()` is the
	 * only method that runs anything, and it runs the parameterized form.
	 *
	 * @return string
	 */
	function get_sql(){
		$sql=" update ".$this->format_identifier($this->get_table())." ";
		foreach($this->get_parts() as $part){
			if($this->debug_mode){
				$part->debug_mode=true;
			}
			$sql.=$part->get_sql();
		}
		return $sql;
	}

	/**
	 * The statement and its parameters, ready for the driver.
	 *
	 * @return mwmod_mw_db_paramstatement_paramquery
	 */
	function get_parameterized_query(){
		$pq=new mwmod_mw_db_paramstatement_paramquery();
		$pq->sql="";
		$pq->appendSQL(" update ".$this->format_identifier($this->get_table())." ");
		foreach($this->get_parts() as $part){
			if($this->debug_mode){
				$part->debug_mode=true;
			}
			$part->append_to_parameterized_sql($pq);
		}
		$this->currentParameterizedQuery=$pq;
		return $pq;
	}

	/**
	 * Run it.
	 *
	 * @return int|false rows affected, or false and `get_error()` says why
	 */
	function execute(){
		$this->error="";
		if(!$this->is_ok()){
			$this->error="no table or no assignments";
			return false;
		}
		if(!$dbman=$this->get_dbman()){
			$this->error="no dbman";
			return false;
		}
		if(!$dbman->useAlwaysParameterizedMode()){
			$dbman->require_parameterized_mode("update ".$this->get_table());
		}
		if(!$dbman->query($this->get_parameterized_query())){
			$this->error=$this->read_driver_error($dbman);
			return false;
		}
		if(!method_exists($dbman,"affected_rows")){
			return 0;
		}
		return (int)$dbman->affected_rows();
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
		$r["error"]=$this->error;
		return $r;
	}

}
?>
