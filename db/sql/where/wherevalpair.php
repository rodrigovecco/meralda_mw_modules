<?php
class mwmod_mw_db_sql_where_wherevalpair extends mwmod_mw_db_sql_where_abs{
	function __construct($field,$val,$cod=false,$querypart=false){
		$this->set_query_part($querypart);
		$this->field=$field;
		
		$this->crit=$val;
		$this->set_cod($cod);
	}
	
	function append_to_parameterized_sql($pq,&$tempSubSQLstr=""){
		$this->debugInfo["prev"]=$tempSubSQLstr;
		if($this->pre_append_to_sql($tempSubSQLstr)){
			
			$this->debugInfo["pre_append_to_sql"]=true;
			
			$pq->appendSQL($this->get_sql_other_prev(),$tempSubSQLstr);	
		}else{
			
			$this->debugInfo["pre_append_to_sql"]=false;
			
			//$pq->appendSQL($this->get_sql_as_first(),$tempSubSQLstr);		
		}
		$pq->appendSQL(" ".$this->field.$this->cond."?",$tempSubSQLstr);
		$pq->addParam($this->crit);

		


		
		
		
	}

	function get_sql_in(){
		/*
		 * A PLACEHOLDER, BECAUSE THERE IS NOTHING SAFE TO PUT HERE.
		 *
		 * `append_to_parameterized_sql()` above is how this clause reaches a statement: the value
		 * becomes `?` and travels as a parameter that the driver binds. This method is the LEGACY
		 * STRING RENDERING, and a criterion cannot be rendered into a string at all without escaping
		 * it by hand — which this codebase does not do. `real_escape_string()` is deprecated for the
		 * reason the annotation gives: it is the mysql_* shape, and the call that replaced it read the
		 * dbman and used it without checking.
		 *
		 * SO THE VALUE IS NOT INLINED. What this returns is not executable SQL, deliberately — it is
		 * the shape of the clause, which is what a debug screen wants, with the criteria listed beside
		 * it (see `mwmod_mw_db_paramstatement_paramquery::getDebugData()`).
		 *
		 * NOBODY SHOULD EXECUTE THE RESULT, and the one caller that used to was fixed in the same
		 * change: `mw/addon/schev/item.php` now hands its query object to
		 * `get_items_by_mwQuery()`, which routes through `get_sql_or_parameterized_query()` and
		 * therefore through the driver's parameter binding. Both drivers in this framework answer
		 * `useAlwaysParameterizedMode() === true`, so every execution path is parameterized; this
		 * string rendering is only ever read by a human.
		 */
		return $this->field.$this->cond."?";
		
		
	}
	
	
}
?>