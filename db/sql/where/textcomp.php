<?php
class mwmod_mw_db_sql_where_textcomp extends mwmod_mw_db_sql_where_wherevalpair{
	public $textCompareMode="contains";
	function __construct($field,$val,$cod=false,$querypart=false){
		$this->set_query_part($querypart);
		$this->field=$field;
		$this->crit=$val;
		$this->set_cod($cod);
	}
	function setCompareMode($mode){
		$this->textCompareMode=$mode;
	}
	function getCompareMode(){
		$clause=$this->textCompareMode;
		switch ($clause) {
			case "startswith":
			case "endswith":
			case "contains":
			case "notcontains": {
				return $clause;	
			}
		}
		return "contains";
	
	}

	
	
	function append_to_parameterized_sql($pq,&$tempSubSQLstr=""){
		
		if($this->pre_append_to_sql($tempSubSQLstr)){
			
			$pq->appendSQL($this->get_sql_other_prev(),$tempSubSQLstr);	
		}

		$r=$this->field;
		$val="?";
		$mode=$this->getCompareMode();
		if($mode=="notcontains"){
			$r.=" NOT";	
		}
		$r.=" LIKE ";
		if($mode=="startswith"){
			$r.="CONCAT(?, '%')";	
		}
		if($mode=="endswith"){
			$r.="CONCAT('%',?)";	
		}
		if($mode=="contains"){
			$r.="CONCAT('%',?,'%')";		
		}
		if($mode=="notcontains"){
			$r.="CONCAT('%',?,'%')";		
		}
		
		$pq->appendSQL(" ".$r,$tempSubSQLstr);
		$pq->addParam($this->crit);

		


		
		
		
	}
	function get_sql_in(){
		/*
		 * THE LEGACY STRING RENDERING CARRIES NO VALUE, for the same reason its parent does not: a
		 * textual criterion cannot be put into a statement without escaping it, and this codebase does
		 * not escape by hand. The executed form is `append_to_parameterized_sql()` above, which binds
		 * the text and wraps it in CONCAT.
		 *
		 * The expression below is reproduced WITH its `?` so a reader of the output can see which
		 * comparison mode is in force; it is a shape, not executable SQL.
		 */
		$r=$this->field;
		$mode=$this->getCompareMode();
		if($mode=="notcontains"){
			$r.=" NOT";	
		}
		$r.=" LIKE ";
		if($mode=="startswith"){
			$r.="CONCAT(?, '%')";	
		}
		if($mode=="endswith"){
			$r.="CONCAT('%',?)";	
		}
		if($mode=="contains"){
			$r.="CONCAT('%',?,'%')";		
		}
		if($mode=="notcontains"){
			$r.="CONCAT('%',?,'%')";		
		}
		return $r;
	}
	
}
?>