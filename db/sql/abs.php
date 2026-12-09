<?php

/**
 * @property-read mwmod_mw_db_mysqli_dbman $dbman
 */
abstract class mwmod_mw_db_sql_abs extends mw_apsubbaseobj{
	private $dbman;
	private $helper;
	var $debug_mode=false;

	function dbModeCheck($mode){
		$man=$this->get_dbman();
		return $man->dbModeCheck($mode);	
	}
	function dbModeCheckMySQL(){
		return $this->dbModeCheck("mysql");
	}
	function dbModeCheckSQLsrv(){
		return $this->dbModeCheck("sqlsrv");
	}
	/**
	 * Quote a column or table NAME, and pass an expression through untouched.
	 *
	 * A NAME IS QUOTED, AN EXPRESSION IS NOT. The write builders take a field name and a value, and
	 * the name is the half that cannot be bound — so it has to be quoted by the builder, in one place,
	 * instead of by each caller who might forget. A plain `[A-Za-z0-9_]` name gets quotes; anything
	 * else is an expression the caller composed (`COUNT(*)`, `a + b`) and quoting it would break it.
	 *
	 * THE DRIVER IS ASKED because SQL Server spells its delimiters differently. If there is no dbman
	 * to ask, MySQL's backticks are used: that is what the rest of this framework writes.
	 *
	 * @param  string $name
	 * @return string
	 */
	function format_identifier($name){
		$name=trim((string)$name);
		if($name===""){
			return "";
		}
		if(!preg_match('/^[A-Za-z0-9_]+$/',$name)){
			return $name;
		}
		if($man=$this->get_dbman()){
			if($man->dbModeCheck("sqlsrv")){
				return "[".$name."]";
			}
		}
		return "`".$name."`";
	}
	/**
	 * @param mixed $txt 
	 * @return void 
	 * @deprecated Uses legacy mysql_* behavior.
	 */
	function real_escape_string($txt){
		$man=$this->get_dbman();
		return $man->real_escape_string($txt);	
	}
	function load_dbman(){
		return 	$this->mainap->get_submanager("db");	
	}
	function get_dbman(){
		return $this->__get_priv_dbman();	
	}
	final function set_dbman($man){
		$this->dbman=$man;
	}
	final function __get_priv_helper(){
		if(!isset($this->helper)){
			$this->helper=new mwmod_mw_ap_helper();
		}
		return $this->helper; 	
	}

	final function __get_priv_dbman(){
		if(!isset($this->dbman)){
			$this->dbman=$this->load_dbman();
		}
		return $this->dbman; 	
	}

	
	
}


?>