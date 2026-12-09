<?php
/**
 * A DELETE, AS AN OBJECT RATHER THAN A STRING.
 *
 * The sibling of `mwmod_mw_db_sql_query` and `mwmod_mw_db_sql_update`. A delete carries no values, so
 * there is nothing here for a parameter to protect — its criteria go through the same bound `where`
 * clause everything else uses, and nothing is inlined.
 *
 * ─────────────────────────────────────────────────────────────────────────────
 * A DELETE WITHOUT A WHERE IS REFUSED, AND THAT IS DIFFERENT FROM AN UPDATE
 * ─────────────────────────────────────────────────────────────────────────────
 * `mwmod_mw_db_sql_update` lets the caller write no criterion, because "set this column on every row"
 * is a real migration and the damage is reversible. Emptied rows are not: there is no statement to
 * undo it, and the mistake arrives from a variable that was empty rather than from intent.
 *
 * So the empty case is refused twice over. `execute()` answers false while there is no criterion, and
 * a caller that really means "everything" has to say so out loud with `allow_without_where(true)`.
 * That single line is the difference between a bug and a decision, and it costs nothing to type.
 */
class mwmod_mw_db_sql_delete extends mwmod_mw_db_sql_abs{

	/** The table being emptied. */
	var $table=false;

	/** Whether a missing WHERE is an instruction rather than a mistake. */
	var $allow_no_where=false;

	/** The last statement built, for a caller or a debug screen. Declared, not dynamic. */
	public $currentParameterizedQuery;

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

	/**
	 * Declare that deleting every row is intended.
	 *
	 * @param  bool $allow
	 * @return bool
	 */
	function allow_without_where($allow=true){
		$this->allow_no_where=(bool)$allow;
		return $this->allow_no_where;
	}

	/** How many criteria were supplied. */
	function count_where(){
		$items=$this->__get_priv_where()->get_items_ok();
		return $items ? sizeof($items) : 0;
	}

	/** True when there is a table, and a criterion or an explicit opt-in. */
	function is_ok(){
		if(!$this->get_table()){
			return false;
		}
		if($this->count_where()>0){
			return true;
		}
		return (bool)$this->allow_no_where;
	}

	/** @return mwmod_mw_db_sql_where the criteria */
	final function __get_priv_where(){
		if(!isset($this->where)){
			$this->where=new mwmod_mw_db_sql_where($this);
		}
		return $this->where;
	}

	/** @return mwmod_mw_db_sql_order ORDER BY — MySQL allows it in a delete */
	final function __get_priv_order(){
		if(!isset($this->order)){
			$this->order=new mwmod_mw_db_sql_order($this);
		}
		return $this->order;
	}

	/** @return mwmod_mw_db_sql_limit LIMIT — MySQL allows it in a delete */
	final function __get_priv_limit(){
		if(!isset($this->limit)){
			$this->limit=new mwmod_mw_db_sql_limit($this);
		}
		return $this->limit;
	}

	function get_parts(){
		return array(
			$this->__get_priv_where(),
			$this->__get_priv_order(),
			$this->__get_priv_limit(),
		);
	}

	/**
	 * The statement as text, for a log or a debug screen.
	 *
	 * @return string
	 */
	function get_sql(){
		$sql=" delete from ".$this->format_identifier($this->get_table())." ";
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
		$pq->appendSQL(" delete from ".$this->format_identifier($this->get_table())." ");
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
	 * @return int|false rows deleted, or false and `get_error()` says why
	 */
	function execute(){
		$this->error="";
		if(!$this->is_ok()){
			$this->error="refused: no where clause. Call allow_without_where(true) if every row should go.";
			return false;
		}
		if(!$dbman=$this->get_dbman()){
			$this->error="no dbman";
			return false;
		}
		if(!$dbman->useAlwaysParameterizedMode()){
			$dbman->require_parameterized_mode("delete from ".$this->get_table());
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
		$r["allow_no_where"]=$this->allow_no_where;
		$r["error"]=$this->error;
		return $r;
	}

}
?>
