<?php

abstract class mwmod_mw_db_sql_value_abs extends mwmod_mw_db_sql_abs{

	public $value=null;
	public $nullAllowed;
	public $paramQueryAllowed=true;
	//this values are set before generaring update or insert sql
	public $row; //not always present
	public $tblman; //not always present

	function setValue($value){
		$this->value=$value;
	}
	function setRow($row){
		//to work with updates
		$this->row=$row;
		$this->setTblMan($row->tblman);
		

	}
	function setTblMan($tblman){
		$this->tblman=$tblman;
		$this->set_dbman($this->tblman->dbman);
	}
	function setField($tblField){

		//$tblField mwmod_mw_db_tblfield
		$this->nullAllowed=$tblField->nullAllowed();


	}
	function getValueAsData(){
		return $this->getValue();
	}
	function getValue(){
		return $this->value;
	}
	function isParamQueryAllowed(){
		return $this->paramQueryAllowed;
	}
	function getValueForParamQuery(){
		return $this->getValue();
	}
	/**
	 * Render this value as a SQL literal.
	 *
	 * THAT IS WHAT IT DOES, AND THAT IS WHY IT IS REFUSED FOR A REAL VALUE. A literal means the value
	 * is spelled into the statement text, which requires escaping it by hand — the deprecated path
	 * this framework has moved off. `NULL` and `''` are still answered, because those are the two
	 * cases that need no escaping and the callers depend on them for null columns.
	 *
	 * THE NON-NULL CASE THROWS, which closes the last hole in the write path. `mwmod_mw_db_row` calls
	 * this when a value object declares `paramQueryAllowed === false`; the only class that does is
	 * `mwmod_mw_db_sql_value_geo`, and `setAsGeo()` is what turns the flag off. Nothing in this
	 * codebase instantiates it, so this throw is unreachable today — and if geo comes back, it must
	 * come back as something the driver can bind, not as a quoted expression.
	 *
	 * @deprecated the unparameterized rendering; use the parameterized write path
	 * @return string
	 * @throws Exception when the value is not null
	 */
	function getSQLValueStrQuoted(){
		if($this->isNull()){
			if($this->nullAllowed){
				return "NULL";
			}
			return "''";
		}
		throw new Exception(
			"mwmod_mw_db: refused to render a SQL literal for " . get_class($this)
			. ". The unparameterized mode is deprecated: a literal inlines the value and depends on"
			. " real_escape_string(). Set paramQueryAllowed to true and let the driver bind it."
		);
	}
	function isNull(){
		if(!isset($this->value)){
			return true;
		}
		if(is_null($this->value)){
			return true;
		}
		return false;
	}

	
	
	
}


?>