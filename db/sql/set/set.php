<?php
/**
 * ONE ASSIGNMENT IN A SET CLAUSE.
 *
 * `field = ?`, never `field = 'value'`. The value travels as a parameter, so nothing here has to know
 * how to quote it — which is the whole point of the deprecation this framework is going through: a
 * value spelled into the statement needs `real_escape_string()`, and that routine is deprecated
 * because it is the mysql_* shape.
 *
 * `NULL` IS THE ONE EXCEPTION, and it is not an exception really: `field = NULL` contains no data to
 * escape, so it is written literally and no parameter is added. Sending a null bound parameter would
 * also work, but `= ?` with a null is a comparison, not an assignment, in some drivers' eyes; writing
 * the keyword keeps the statement unambiguous.
 */
class mwmod_mw_db_sql_set_set extends mwmod_mw_db_sql_querysubpart{

	var $field;
	var $value;

	function __construct($field,$value,$cod=false,$querypart=false){
		$this->set_query_part($querypart);
		$this->field=$field;
		$this->value=$value;
		$this->set_cod($cod);
	}

	/** A named column is required; a nameless assignment is not a statement. */
	function is_ok(){
		return trim((string)$this->field)!=="";
	}

	function is_null_value(){
		return is_null($this->value);
	}

	function get_sql_in(){
		if(!$this->is_ok()){
			return "";
		}
		$field=$this->format_identifier($this->field);
		if($this->is_null_value()){
			return $field."=NULL";
		}
		return $field."=?";
	}

	/**
	 * Render the assignment for a legacy string statement.
	 *
	 * The shape only — see the class note. This is what a debug screen reads.
	 */
	function get_sql(){
		return $this->get_sql_in();
	}

	function append_to_parameterized_sql($pq,&$tempSubSQLstr=""){
		if(!$this->is_ok()){
			return false;
		}
		if($this->pre_append_to_sql($tempSubSQLstr)){
			$pq->appendSQL($this->get_sql_other_prev(),$tempSubSQLstr);
		}
		$pq->appendSQL($this->get_sql_in(),$tempSubSQLstr);
		if(!$this->is_null_value()){
			$pq->addParam($this->value);
		}
		return true;
	}

}
?>
