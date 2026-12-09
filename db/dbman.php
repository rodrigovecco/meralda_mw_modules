<?php
abstract class mwmod_mw_db_dbman extends mw_apsubbaseobj{
	private $__dbcfg;
	private $__dblink;
	private $_connected;
	private $_tblmanagers;
	private $_viewsmanagers;
	public $lastException;
	function __construct($ap){
		$this->init($ap);	
	}
	//db methods
	function do_connect($cfg){
		/*
		if ($dblink=mysql_connect ($cfg["host"],$cfg["user"],$cfg["pass"],true)){
			if (mysql_selectdb($cfg["db"],$dblink)){
				mysql_set_charset($cfg["charset"],$dblink); 
				return $dblink;
						
			}
		}
			*/
			
	}
	////////////////views no implemented
	/**
	 * @param mixed $cod 
	 * @return mwmod_mw_db_mysqli_view 
	 */
	function get_view_manager($cod){
		if(!$cod=$this->check_str_key($cod)){
			return false;	
		}
		if(!$this->_init_views_managers()){
			return false;	
		}
		return $this->_viewsmanagers[$cod]??null;
		
	}

	final function get_views_managers(){
		if(!$this->_init_views_managers()){
			return false;	
		}
		return $this->_viewsmanagers;
	}
	function create_view_man_def($tbl){
		return false;
		/*
		if(!$tbl=$this->check_str_key($tbl)){
			return false;	
		}
		$man=new mwmod_mw_db_tbl($this,$tbl);
		return $man;
		*/
			
	}
	function create_view_man($tbl){
		if(!$tbl=$this->check_str_key($tbl)){
			return false;	
		}
		$method="create_view_man_view_".$tbl;
		if(method_exists($this,$method)){
			return $this->$method($tbl);	
		}
		return $this->create_view_man_def($tbl);	
	
			
	}
	function create_views_managers(){
		return false;	
		
			
	}
	private function _init_views_managers(){
		if(isset($this->_viewsmanagers)){
			return true;	
		}
		$this->_viewsmanagers=array();
		if(!$mans=$this->create_views_managers()){
			return false;
		}
		if(is_array($mans)){
			$this->_viewsmanagers=$mans;
			return true;	
		}
	}



















	//////////
	/**
	 * Whether this driver binds every value instead of inlining it.
	 *
	 * THE FALSE ANSWER IS DEPRECATED. A driver that answers false makes the write helpers render
	 * statements with the values spelled into the text, which means every one of them depends on
	 * `real_escape_string()` — the legacy mysql_* shape — to be safe. That is the mode this
	 * framework has moved off: `mwmod_mw_db_mysqli_dbman` answers true, `sqlsrv` inherits it, and
	 * every write path in the application therefore goes through prepared statements.
	 *
	 * THE FALSE ANSWER IS NOT SILENTLY HONOURED ANY MORE. Each write helper that would have taken
	 * the inlining branch calls `require_parameterized_mode()` instead, so a driver that cannot bind
	 * fails loudly at the first write rather than producing statements whose safety depends on an
	 * escaping routine nobody re-checks. See that method for what a caller sees.
	 *
	 * @deprecated returning false. A driver that does so cannot use the write helpers.
	 * @return bool
	 */
	function useAlwaysParameterizedMode(){
		return false;
	}

	/**
	 * REFUSE TO WRITE WITHOUT PARAMETERS.
	 *
	 * Called by every helper whose other branch would spell values into the statement text. It throws
	 * rather than answering false because there is no safe degradation: an INSERT or an UPDATE built
	 * without binding either escapes correctly — which is exactly the deprecated `real_escape_string()`
	 * path — or corrupts data, and a write that answers "no" while reporting success is the same class
	 * of loss as a report reading low.
	 *
	 * THE THROW CANNOT FIRE ON THE SHIPPED DRIVERS. `mwmod_mw_db_mysqli_dbman::useAlwaysParameterizedMode()`
	 * answers true and `sqlsrv` inherits it, so this is a boundary for the NEXT driver, not a change in
	 * today's behaviour. That is what makes it worth having: the failure lands on whoever adds a driver,
	 * at the first write, with the reason in the message — instead of on a learner whose apostrophe
	 * broke an INSERT six months later.
	 *
	 * @param  string $what the operation being refused, for the message
	 * @return void
	 * @throws Exception always
	 */
	final function require_parameterized_mode($what){
		throw new Exception(
			"mwmod_mw_db: refused " . $what . " because this driver does not support parameterized"
			. " statements. The unparameterized mode is deprecated: it inlines values and depends on"
			. " real_escape_string(), which is itself deprecated. Use a driver that answers"
			. " useAlwaysParameterizedMode() === true."
		);
	}

	/** @return mwmod_mw_db_sql_query  */
	function new_query(){
		$query=new mwmod_mw_db_sql_query();
		$query->set_dbman($this);
		return $query;	
	}
	/**
	 * A parameterized UPDATE builder for a table.
	 *
	 * THE THREE WRITE BUILDERS BELOW EXIST BESIDE new_query() so that the statement with values in it
	 * is assembled by an object that binds them, and not by string concatenation. They all refuse to
	 * run when the driver cannot bind — see require_parameterized_mode().
	 *
	 * @param  string $table
	 * @return mwmod_mw_db_sql_update
	 */
	function new_update($table=false){
		$query=new mwmod_mw_db_sql_update($table);
		$query->set_dbman($this);
		return $query;
	}
	/**
	 * A parameterized DELETE builder for a table.
	 *
	 * @param  string $table
	 * @return mwmod_mw_db_sql_delete
	 */
	function new_delete($table=false){
		$query=new mwmod_mw_db_sql_delete($table);
		$query->set_dbman($this);
		return $query;
	}
	/**
	 * A parameterized INSERT builder for a table.
	 *
	 * @param  string $table
	 * @return mwmod_mw_db_sql_insert
	 */
	function new_insert($table=false){
		$query=new mwmod_mw_db_sql_insert($table);
		$query->set_dbman($this);
		return $query;
	}
	function dbModeCheck($mode){
		if($mode=="mysql"){
			return true;
		}
		return false;	
	}
	function dbModeCheckMySQL(){
		return $this->dbModeCheck("mysql");
	}
	function dbModeCheckSQLsrv(){
		return $this->dbModeCheck("sqlsrv");
	}
	function query($sql){
		if(!$l=$this->get_link()){
			return false;	
		}
		if(!is_string($sql)){
			return false;
		}
		/*
	
		if($query=mysql_query($sql,$l)){
			return 	$query;
		}
			*/
	}
	function fetch_array($query){
		
		
		//return mysql_fetch_array($query);	
	}
	
	function fetch_assoc($query){
		
		
		//return mysql_fetch_assoc($query);	
	}
	/**
	 * @param mixed $txt 
	 * @return void 
	 * @deprecated Uses legacy mysql_* behavior.
	 */
	function real_escape_string($txt){
		//return mysql_real_escape_string($txt);	
	}
	function insert($sql){
		if(!is_string($sql)){
			return false;
		}
		if(!$l=$this->get_link()){
			return false;	
		}
		/*
		if($query=mysql_query($sql,$l)){
			return 	mysql_insert_id($l);
		}
			*/
	}
	function exec_update($sql,$unsafe=false){
		if(!is_string($sql)){
			return false;
		}
		if($unsafe){
			$this->query("SET SQL_SAFE_UPDATES = 0;");	
		}
		$r=$this->query_get_affected_rows($sql);
		if($unsafe){
			$this->query("SET SQL_SAFE_UPDATES = 1;");	
		}
		return $r;
			
	}
	function exec_delete($sql,$unsafe=false){
		if(!is_string($sql)){
			return false;
		}
		if($unsafe){
			$this->query("SET SQL_SAFE_UPDATES = 0;");	
		}
		$r=$this->query_get_affected_rows($sql);
		if($unsafe){
			$this->query("SET SQL_SAFE_UPDATES = 1;");	
		}
		return $r;
			
	}
	function query_get_affected_rows($sql){
		if(!is_string($sql)){
			return false;
		}
		if(!$l=$this->get_link()){
			return false;	
		}
		/*
		if($query=mysql_query($sql,$l)){
			return 	mysql_affected_rows($l);
		}
			*/
	}
	function get_error(){
		if(!$l=$this->get_link()){
			
			return false;	
		}
		//return mysql_error($l);
			
	}
	function get_errorno(){
		if(!$l=$this->get_link()){
			
			return false;	
		}
		//return mysql_errno($l);
			
	}
	function affected_rows(){
		if(!$l=$this->get_link()){
			
			return false;	
		}
		//return mysql_affected_rows($l);
			
	}
	
	///////////////////
	function get_value_as_date($val){
		if(!$val){
			return "";	
		}
		
		if($val=="0000-00-00"){
			return "";	
		}
		if($val=="0000-00-00 00:00:00"){
			return "";	
		}
		return $val;
		
	}

	function fix_data_values(&$data,$date_keys){
		if(!is_array($date_keys)){
			$date_keys=explode(",",$date_keys);	
		}
		foreach($date_keys as $cod){
			$data[$cod]=$this->get_value_as_date($data[$cod]);	
		}
		return $data;
	}
	function format_time($time=true){
		if($time===true){
			$time=time();	
		}elseif(is_string($time)){
			$time=strtotime($time);	
		}
		if(!$time){
			return false;	
		}
		if(!is_numeric($time)){
			return false;	
		}
		return date("Y-m-d H:i:s",$time);
	}
	
	
	
	function get_array_data_from_sql($sql,$idfield="id"){
		//modificado 2024-01-28
		if(!$query=$this->query($sql)){
			return false;
		}
		$num=0;
		$r=array();
		while ($data=$this->fetch_assoc($query)){
			$num++;
			if($idfield){
				$id=$data[$idfield];
			}else{
				$id=$num;
			}
			$r[$id]=$data;	
		}
		return $r;
	}

	function get_array_from_sql($sql){
		if(!$q=$this->query($sql)){
			return false;	
		}
		return $this->fetch_assoc($q);
	}
	function get_field_from_sql($sql,$field){
		if(!$data=$this->get_array_from_sql($sql)){
			return false;	
		}
		return $data[$field];
	}

	function get_tbl_manager($cod){
		if(!$cod=$this->check_str_key($cod)){
			return false;	
		}
		if(!$this->_init_tbl_managers()){
			return false;	
		}
		return $this->_tblmanagers[$cod]??null;
		
	}

	final function get_tbl_managers(){
		if(!$this->_init_tbl_managers()){
			return false;	
		}
		return $this->_tblmanagers;
	}
	function create_tbl_man_def($tbl){
		if(!$tbl=$this->check_str_key($tbl)){
			return false;	
		}
		$man=new mwmod_mw_db_tbl($this,$tbl);
		return $man;
			
	}
	function create_tbl_man($tbl){
		if(!$tbl=$this->check_str_key($tbl)){
			return false;	
		}
		$method="create_tbl_man_tbl_".$tbl;
		if(method_exists($this,$method)){
			return $this->$method($tbl);	
		}
		return $this->create_tbl_man_def($tbl);	
	
			
	}
	function create_tbl_managers(){
		$sql = "SHOW TABLES";
		
		if(!$query=$this->query($sql)){
			return false;	
		}
		$r=array();
		if ($array=$this->fetch_array($query)){
			do{
				if($tbl=$array[0]){
					if($man=$this->create_tbl_man($tbl)){
						$r[$tbl]=$man;	
					}
				}
			}while ($array=$this->fetch_array($query));
		}
		if(sizeof($r)){
			return $r;	
		}
			
	}
	private function _init_tbl_managers(){
		if(isset($this->_tblmanagers)){
			return true;	
		}
		if(!$mans=$this->create_tbl_managers()){
			return false;
		}
		if(is_array($mans)){
			$this->_tblmanagers=$mans;
			return true;	
		}
	}
	
	function query_debug($sql){
		if(!is_string($sql)){
			return false;
		}
		$r=array();
		$r["sql"]=$sql;
		$r["ok"]=false;
		if(!$l=$this->get_link()){
			$r["error"]="DB not connected";
			return $r;	
		}
	
		//if($query=mysql_query($sql,$l)){
		if($query=$this->query($sql)){
			$r["result"]=$query;
			$r["ok"]=true;
			$r["affected_rows"]=$this->affected_rows();
			
			//return 	$query;
		}else{
			$r["error"]=$this->get_error();	
			$r["errornum"]=$this->get_errorno();	
		}
		return $r;	
	}
	
	final function get_link(){
		if(!$this->_connected){
			return false;	
		}
		
		return $this->__dblink;	
	}
	final function connect(){
		if(	$this->_connected){
			return true;	
		}
		if(!$cfg=$this->__dbcfg){
			return false;	
		}
		unset($this->__dblink);	
		
		if ($dblink=$this->do_connect($cfg)){
			$this->__dblink=$dblink;
			$this->_connected=true;
			return true;
			
		}
		

	}
	final function unconnect(){
		unset($this->_connected);	
		unset($this->__dblink);	
	}
	final function set_db_cfg($cfg){
		$this->unconnect();
		unset($this->__dbcfg);	
		if(!is_array($cfg)){
			return false;	
		}
		if(!$cfg["host"]){
			return false;	
		}
		if(!$cfg["user"]){
			return false;	
		}
		if(!$cfg["db"]){
			return false;	
		}
		if(!$cfg["pass"]){
			return false;	
		}
		if(!isset($cfg["charset"])){
			$cfg["charset"]="utf8";	
		}
		if(!$cfg["charset"]){
			$cfg["charset"]="utf8";	
		}
		$this->__dbcfg=$cfg;
		return true;
	}
	final function init($ap){
		$this->set_mainap($ap);	
	}

	
	
	
}
?>