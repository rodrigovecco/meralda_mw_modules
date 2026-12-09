<?php
/**
 * A TABLE DEFINITION, assembled column by column.
 *
 * STATUS: NO CALLERS YET, AND NO WAY TO EMIT ITS TABLE. This class can declare columns
 * (`add_field_id()`, `add_fields_varchar()`, `add_fields_int()`) and each field can write its own
 * definition, but nothing composes the set into `CREATE TABLE`. Until that exists this is a
 * half-built tool, and it is documented as one so the next reader does not conclude it is in use.
 *
 * THE COLUMN ADDITION WAS BROKEN FOR THE SINGLE-COLUMN CASE until 2026-12-09: the arrays are keyed
 * by column name, and the one-element shortcut read `$items[0]`, which never exists — so
 * `add_fields_varchar("title")`, the commonest call there is, answered false. See add_fields().
 */
class  mwmod_mw_db_tbldef extends mw_apsubbaseobj{
	private $dbman;
	private $tbl_name;
	private $tblman;
	private $_fields=array();
	private $_keys=array();
	
	/*
	private $tblfields;
	private $id_field="id";
	private $items=array();
	private $items2preload=array();
	private $allitems;
	*/
	function __construct($tbl_name,$dbman=false){
		$this->init($tbl_name,$dbman);	
	}
	
	
	function add_field_id($id="id"){
		$item= new mwmod_mw_db_fields_int($id);
		$item->AUTO_INCREMENT=true;
		
		if(!$new_item=$this->add_field($item)){
			return false;	
		}
		//falta set_prim_key
		return $new_item;
	}
	function add_fields_varchar($codsstr,$Length=255,$DEFAULT=""){
		if(!$cods=$this->get_new_fields_codes_from_str($codsstr)){
			return false;	
		}
		$items=array();
		foreach($cods as $cod){
			$items[$cod]=new mwmod_mw_db_fields_varchar($cod,$Length,$DEFAULT);
		}
		return $this->add_fields($items);
	}
	
	function add_fields_int($codsstr,$UNSIGNED=true){
		if(!$cods=$this->get_new_fields_codes_from_str($codsstr)){
			return false;	
		}
		$items=array();
		foreach($cods as $cod){
			$items[$cod]=new mwmod_mw_db_fields_int($cod,$UNSIGNED);
		}
		return $this->add_fields($items);
	}
	private function get_new_fields_codes_from_str($codsstr){
		if(!$codsstr){
			return false;	
		}
		$r=array();
		$codsstr=str_replace(" ",",",$codsstr);
		$cods=explode(",",$codsstr);
		foreach($cods as $cod){
			if($cod=trim($cod)){
				$r[$cod]=$cod;	
			}
				
		}
		if(sizeof($r)){
			return $r;	
		}
	}
	
	function add_fields($items){
		if(!$items){
			return false;	
		}
		if(!is_array($items)){
			return false;	
		}
		if(sizeof($items)){
			if(sizeof($items)==1){
				/*
				 * THE ONE-ELEMENT CASE IS NOT `$items[0]`. These arrays are KEYED BY COLUMN NAME
				 * (`$items[$cod] = new mwmod_mw_db_fields_...`), so index zero never exists and the old
				 * line read an undefined key, passed null to add_field() and answered FALSE — for the
				 * commonest call there is, a single column. `reset()` reads the first value whatever its
				 * key, and says nothing about the key because the caller does not know it either.
				 */
				return $this->add_field(reset($items));	
			}
			$r=array();
			foreach($items as $cod=>$item){
				if($this->add_field($item)){
					$r[$cod]=$item;	
				}
			}
			return $r;
	
		}
	}
	/**
	 * One field of this definition, or false.
	 *
	 * The `??` is not defensive noise: `$this->_fields[$cod]` on an unknown name is an undefined-key
	 * warning in PHP 8 and answers null, and a caller asking whether a column was declared is asking
	 * a yes-or-no question. This class's other readers already answer false for "not there".
	 */
	final function get_field($cod){
		if(!$cod){
			return false;	
		}
		return $this->_fields[$cod]??false;
	}

	final function add_field($item){
		if(!$item){
			return false;	
		}
		if(!is_object($item)){
			return false;	
		}
		$cod=$item->cod;
		$this->_fields[$cod]=$item;
		$item->set_tbldef($this);
		return $item;
	}
	
	
	////
	function get_tbl_man(){
		if($this->tblman){
			return $this->tblman;	
		}
		return $this->set_tbl_man_from_db_man();
		
	}
	function set_tbl_man_from_db_man(){
		if($this->tblman){
			return $this->tblman;	
		}
		if(!$this->dbman){
			return false;	
		}
		if($man=$this->dbman->get_tbl_manager($this->tbl_name)){
			return $this->set_tbl_man($man);
		}
	}
	final function set_tbl_man($tbl_man=false){
		if($tbl_man){
			$this->tblman=$tbl_man;
			return $tbl_man;
		}
	}
	
	final function set_db_man($dbman=false){
		if($dbman){
			$this->dbman=$dbman;	
		}
	}
	final function init($tbl_name,$dbman=false){
		$this->tbl_name=$tbl_name;
		$this->set_db_man($dbman);
	}
	final function __get_priv_dbman(){
		return $this->dbman; 	
	}
	final function __get_priv_tbl_name(){
		return $this->tbl_name; 	
	}
	final function __get_priv_tblman(){
		return $this->tblman; 	
	}
	
}

?>