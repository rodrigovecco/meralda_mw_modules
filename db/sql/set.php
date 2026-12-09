<?php
/**
 * THE SET CLAUSE OF AN UPDATE — the sibling of `mwmod_mw_db_sql_select`.
 *
 * It is a query part like the others, so it composes: an update has one, a where has one, an order
 * has one, and `mwmod_mw_db_sql_update` walks them.
 *
 * TWO WAYS IN, and they are the same thing:
 *
 *   $update->set->add_set("status", "active");
 *   $update->set->set_values(array("status" => "active", "updated_at" => $now));
 *
 * The second exists because a caller almost always has an array already — a form payload, a row it
 * just read — and looping at the call site is how a value accidentally arrives as an array.
 */
class mwmod_mw_db_sql_set extends mwmod_mw_db_sql_querypart{

	function __construct($query=false){
		if($query){
			$this->set_query($query);
		}
	}

	/**
	 * Assign one column.
	 *
	 * @param  string $field column name, or an expression the caller built
	 * @param  mixed  $value bound as a parameter; null is written as the NULL keyword
	 * @param  string $cod   optional key, for replacing the same assignment
	 * @return mwmod_mw_db_sql_set_set
	 */
	function add_set($field,$value,$cod=false){
		$item=new mwmod_mw_db_sql_set_set($field,$value,$cod,$this);
		return $this->add_item($item);
	}

	/**
	 * Assign every pair of an array.
	 *
	 * An array VALUE is skipped rather than bound: a scalar column cannot hold an array, and binding
	 * one would either fail or store the word "Array". The caller gets fewer assignments instead of a
	 * corrupted row, and `count_items()` lets it notice.
	 */
	function set_values($data){
		if(!is_array($data)){
			return false;
		}
		$n=0;
		foreach($data as $field=>$value){
			if(!is_string($field) || is_array($value)){
				continue;
			}
			if($this->add_set($field,$value)){
				$n++;
			}
		}
		return $n;
	}

	/** How many assignments survived — 0 means the statement must not be written. */
	function count_items(){
		$items=$this->get_items_ok();
		return $items ? sizeof($items) : 0;
	}

	function get_sql_no_items(){
		return "";
	}

	function get_sql_start(){
		return " set ";
	}

	function get_sql_end(){
		return " ";
	}

}
?>
