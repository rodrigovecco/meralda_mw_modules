<?php
class mwmod_mw_db_sql_where_wheretime extends mwmod_mw_db_sql_where_abs{
	var $time;
	var $include_hour=false;

	
	function __construct($field,$timeOrDate,$cod=false,$querypart=false){
		$this->set_query_part($querypart);
		$this->field=$field;
		
		$this->set_cod($cod);
		$this->set_time($timeOrDate);
	}
	function set_time($timeOrDate){
		if(!$timeOrDate){
			return false;	
		}
		
		if($time=$this->helper->dateman->checkTimeOrDate($timeOrDate)){
			$this->time=$time;
			return $this->time;	
		}
		
	}
	
	function is_ok(){
		if(!$this->time){
			return false;
		}
		/*
		 * THE CLAUSE IS ONLY WRITABLE IF THE VALUE HAS A DATE'S SHAPE, and this is the right place to
		 * decide it: `mwmod_mw_db_sql_querypart::get_items_ok()` skips every item whose `is_ok()` is
		 * false, so refusing here DROPS the condition instead of emitting `< ''` — a filter that
		 * matches nothing while looking like a deliberate answer.
		 *
		 * The only shapes date() can produce for a timestamp are these two, which is also what makes
		 * get_sql_in() safe to quote without escaping: see its note.
		 */
		return (bool) preg_match('/^\d{4}-\d{2}-\d{2}( \d{2}:\d{2}:\d{2})?$/', $this->get_sql_formated_right());
	}
	
	function get_sql_formated_left(){
		if(!$this->include_hour){
			return "DATE_FORMAT(".$this->field.",'%Y-%m-%d')";	
		}
		return $this->field;
		
	}
	function get_sql_formated_right(){
		if(!$this->time){
			return "";	
		}
		return $this->helper->dateman->get_sys_date($this->time,$this->include_hour);
	}

	function append_to_parameterized_sql($pq,&$tempSubSQLstr=""){
		if(!$this->is_ok()){
			return "";	
		}
		if($this->pre_append_to_sql($tempSubSQLstr)){
			
			$pq->appendSQL($this->get_sql_other_prev(),$tempSubSQLstr);	
		}
		if($this->dbModeCheckSQLsrv()){
			if(!$this->include_hour){
				$pq->appendSQL(" CONVERT(date, ".$this->field.")".$this->cond."?",$tempSubSQLstr);
				$pq->addParam(date("Y-m-d",$this->time));

			}else{
	 			$pq->appendSQL(" CONVERT(datetime, " . $this->field . ")" . $this->cond . "?", $tempSubSQLstr);
	       		$pq->addParam(date("Y-m-d H:i:s", $this->time));
			}


		}else{

			if(!$this->include_hour){
				$pq->appendSQL(" ".$this->get_sql_formated_left().$this->cond."?",$tempSubSQLstr);
				$pq->addParam(date("Y-m-d",$this->time));

			}else{
	 			$pq->appendSQL(" ".$this->get_sql_formated_left().$this->cond."?", $tempSubSQLstr);
	       		$pq->addParam(date("Y-m-d H:i:s", $this->time));
			}
		}



		
		
		
	}
	function get_sql_in(){
		if(!$this->is_ok()){
			return "";	
		}
		/*
		 * NO ESCAPING, AND THAT IS THE FIX THE TODO ASKED FOR.
		 *
		 * The right-hand side is not input. It is `date()` applied to a timestamp that
		 * `checkTimeOrDate()` already validated in set_time(), so its only possible forms are
		 * `Y-m-d` and `Y-m-d H:i:s` and neither can carry a quote. Escaping it bought nothing and
		 * cost three things: a dbman round-trip per condition; a fatal when `get_dbman()` is false,
		 * because `mwmod_mw_db_sql_abs::real_escape_string()` dereferences it without checking; and
		 * an empty string when the mysqli link was absent — which silently produced `field < ''`
		 * rather than failing.
		 *
		 * `is_ok()` above now enforces the shape, so the value can be quoted directly. This is
		 * stricter than the escape was: a corrupted timestamp is refused instead of being written.
		 */
		return $this->get_sql_formated_left().$this->cond."'".$this->get_sql_formated_right()."'";
		
		
	}
	
	
}
?>