<?php
class mwmod_mw_db_sql_where_dateok extends mwmod_mw_db_sql_where_abs{
	function __construct($field,$cod=false,$querypart=false){
		$this->set_query_part($querypart);
		$this->field=$field;
		$this->set_cod($cod);
		$this->set_operator(">");
	}
	function get_sql_formated_left(){
		return $this->field;
		
	}
	function append_to_parameterized_sql($pq,&$tempSubSQLstr=""){
		if(!$this->is_ok()){
			return "";	
		}
		if($this->pre_append_to_sql($tempSubSQLstr)){
			
			$pq->appendSQL($this->get_sql_other_prev(),$tempSubSQLstr);	
		}
		if($this->dbModeCheckSQLsrv()){
			//only allows op >!!!!


			$pq->appendSQL(" TRY_CONVERT(datetime, ".$this->field.") IS NOT NULL",$tempSubSQLstr);
			

		}else{
			
			$pq->appendSQL(" ".$this->get_sql_in(),$tempSubSQLstr);
			

			
		}



		
		
		
	}
	function get_sql_formated_right(){
		return "0000-00-00";	
	}
	function get_sql_in(){
		if(!$this->is_ok()){
			return "";	
		}
		/*
		 * THE RIGHT-HAND SIDE IS A LITERAL OF THIS CLASS, not a value from anywhere: the last method
		 * returns the constant "0000-00-00" written eight lines above. Escaping a compile-time constant
		 * cannot change it and cannot be told to — but the call was not harmless, because
		 * `real_escape_string()` answers "" when there is no connection, and `field > ''` is TRUE for
		 * every non-empty date. The guard that exists to ask "is this date set" therefore stopped
		 * guarding, silently, on exactly the installations where the clause was built without a dbman.
		 *
		 * Quoting it directly removes that path. The value is fixed, so it can be quoted safely.
		 */
		return $this->get_sql_formated_left().$this->cond."'" . $this->get_sql_formated_right() . "'";
		
	}
	
}
?>