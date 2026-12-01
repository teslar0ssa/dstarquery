<?php
error_reporting(E_ALL);
echo "<html>";

echo "<style type='text/css'>";

echo "BODY { scrollbar-base-color: #99CCFF ; scrollbar-arrow-color: white;scrollbar-DarkShadow-Color: blue; font-family: Trebuchet MS; font-size: 18px; }";

echo "table { font-family: Trebuchet MS; font-size: 15px; margin-top: 0px; margin-right: 0px; margin-bottom: 0px; margin-left: 0px;padding-top: 0px;padding-right: 0px;padding-bottom: 0px;padding-left: 0px;}";

?>
        .tooltip {
	    border-bottom:  1px dotted #0077AA;
	    cursor:	    help;
	}	
	 
	.tooltip::after {
	    background:	    rgba(0, 0, 0, 0.8);
	    border-radius:  8px 8px 8px 0px;
	    box-shadow:	    1px 1px 10px rgba(0, 0, 0, 0.5);
	    color:	    #FFF;
	    content:	    attr(data-tooltip); /* The main part of the code, determining the content of the pop-up prompt */
	    margin-top:	    -24px;
	    opacity:	    0; /* Our element is transparent... */
	    padding:	    3px 7px;
	    position:	    absolute;
	    visibility:	    hidden; /* ...and hidden. */
	             
	    transition:	    all 0.4s ease-in-out; /* To add some smoothness */
	}	
	         
	.tooltip:hover::after {
	    opacity:	    1; /* Make it visible */
	    visibility:	    visible;
	}		
<?php

echo "</style>";

echo "<title>D*STAR Information Query - KI4SWY/KE5BMS</title><body>";

echo "<!--[if IE]>
       <font style=\"font-size: 11px\">
       <font color=\"red\"><b>Warning:</b></font> This site uses HTML5. <i>You should consider an HTML5 compatiable browser.</i> Internet Explorer doesn't count, <a href=\"http://www.html5test.com\">it doesn't do it right</a>.<br><br>
       </font>
       <![endif]-->";

echo "D*STAR Information Query (KI4SWY/KE5BMS)<br><font style=\"font-size: 12px\"><span class=\"tooltip\" data-tooltip=\"This site is useful for D*STAR users and administrators alike. Users can enter their callsign below to see what the D*STAR network shows registered to them. It will show all registered terminals and at which gateways. It will also show where the last TX took place for each terminal. Administrators can use it to diagnose problems with terminal registration or to ensure a new registration request on their gateway is not a duplicate. The database is replicated twice an hour for very up to date data. Simply enter the callsign in the box below and click the Lookup button to get started.\">What does this site do?</font></span>";

echo "<!--[if IE]>
       <font style=\"font-size: 11px\">
       &lt;-- This doesn't work in Internet Explorer. The short version is to enter a call sign below, press the lookup button, and you'll get information about the callsign.
       </font>
       <![endif]-->";

echo "<hr>";

echo "<br>UPDATE: <font color='#FF0000'>We're back!</font> 29-NOV-26: We lost the router for this over Thanksgiving, but it's back online now! Sorry for the outage.<br><br><hr><br>";

echo "<font style=\"font-size: 12px;font-family: Courier\">Current DB timestamp is: ";
include('backup.ts');
echo "<br><br></font>";

$callsign = trim($_POST["callsign"]);
$referer = $_SERVER["HTTP_REFERER"];

if ($callsign == "") {

$callsign = trim($_GET["callsign"]);

}


if ($callsign != "") {

if (preg_match("/^([A-Za-z0-9])*$/", $callsign))
{

	$callsign = strtoupper($callsign);

	echo "The callsign you have entered is: <font color=#0000ff>" . $callsign . "</font><br><br>";
        
        $opurl = "http://callook.info/".$callsign."/xml";
	$opinfo = simplexml_load_file($opurl);
    
        // echo "debug: type: ".$opinfo->type."; status: ".$opinfo->status."; class: ".$opinfo->current->class."<br>";
        
        if($opinfo->status=="VALID" && $opinfo->type=="PERSON") {
        
                        echo "<table cellspacing=0 cellpadding=0 border=1>";
                        echo "<tr bgcolor=##4C7D7E>";
                        echo "<td><font color=#ffffff><center>Operator Information - <font size=\"-1\">(via <a href=\"http://callook.info/\">callook.info</a>)</font></center></font></td>"; 
	                echo "</tr>";
	                echo "<tr>";
	                echo "<td>";
        
			echo "<table width='100%' cellpadding=3 cellspacing=0 border=1>";
			echo "<tr bgcolor=#000000>";
			echo "<td><font color=#ffffff><center>Status</center></font></td>";
			echo "<td><font color=#ffffff><center>Class</center></font></td>";
			echo "<td><font color=#ffffff><center>Expires</center></font></td>";
			echo "<td><font color=#ffffff><center>ULS</center></font></td>";
			echo "<td><font color=#ffffff><center>Name</center></font></td>";
			echo "<td><font color=#ffffff><center>Location</center></font></td>";
			echo "</tr>";
	                echo "<tr>";
	                echo "<td><center>".$opinfo->status."</center></td><td><center>".$opinfo->current->class."</center></td><td><center>".$opinfo->otherinfo->expirydate."</center></td><td><center><a href=\"".$opinfo->otherinfo->ulsurl."\">Link</a></center></td><td>".$opinfo->name."</td><td>".$opinfo->address->line2."</center></td></tr>";
	                echo "</table>";
	                echo "</table>";
    
        }
        if($opinfo->status=="VALID" && $opinfo->type=="CLUB") {

	                $trusturl = "http://callook.info/".$opinfo->trustee->callsign."/xml";
	                $trustinfo = simplexml_load_file($trusturl);
	    
                        echo "<table cellspacing=0 cellpadding=0 border=1>";
                        echo "<tr bgcolor=##4C7D7E>";
                        echo "<td><font color=#ffffff><center>Station Information - <font size=\"-1\">(via <a href=\"http://callook.info/\">callook.info</a>)</font></center></font></td>"; 
	                echo "</tr>";
	                echo "<tr>";
	                echo "<td>";
        
			echo "<table width='100%' cellpadding=3 cellspacing=0 border=1>";
			echo "<tr bgcolor=#000000>";
			echo "<td><font color=#ffffff><center>Status</center></font></td>";
			echo "<td><font color=#ffffff><center>Expires</center></font></td>";
			echo "<td><font color=#ffffff><center>ULS</center></font></td>";
			echo "<td><font color=#ffffff><center>Name</center></font></td>";
			echo "<td><font color=#ffffff><center>Location</center></font></td>";
			echo "</tr>";
	                echo "<tr>";
	                echo "<td><center>".$opinfo->status."</center></td><td><center>".$opinfo->otherinfo->expirydate."</center></td><td><center><a href=\"".$opinfo->otherinfo->ulsurl."\">Link</a></center></td><td>".$opinfo->name."</td><td>".$opinfo->address->line2."</center></td></tr>";
	                echo "</table>";
                        echo "<tr bgcolor=##4C7D7E>";
                        echo "<td><font color=#ffffff><center>Trustee Information - <font size=\"-1\">(via <a href=\"http://callook.info/\">callook.info</a>)</font></center></font></td>"; 
	                echo "</tr>";
	                echo "<tr>";
	                echo "<td>";
        
			echo "<table width='100%' cellpadding=3 cellspacing=0 border=1>";
			echo "<tr bgcolor=#000000>";
			echo "<td><font color=#ffffff><center>Status</center></font></td>";
			echo "<td><font color=#ffffff><center>Class</center></font></td>";
			echo "<td><font color=#ffffff><center>Expires</center></font></td>";
			echo "<td><font color=#ffffff><center>ULS</center></font></td>";
			echo "<td><font color=#ffffff><center>Name</center></font></td>";
			echo "<td><font color=#ffffff><center>Call</center></font></td>";
			echo "</tr>";
	                echo "<tr>";
	                echo "<td><center>".$trustinfo->status."</center></td><td><center>".$trustinfo->current->class."</center></td><td><center>".$trustinfo->otherinfo->expirydate."</center></td><td><center><a href=\"".$trustinfo->otherinfo->ulsurl."\">Link</a></center></td><td>".$trustinfo->name."</td><td><center>".$trustinfo->current->callsign."</center></td></tr>";
	                echo "</table>";
	                echo "</table>";
 	                echo "</table>";
    
        }

        echo "<br>";
        
	// echo "<br>Information about this callsign:<br>";
	
	$dbh = pg_connect("host=127.0.0.1 dbname=dstar_global user=postgres");

	if (!$dbh) {
     		echo "Error in connection: " . pg_last_error() ."<br>";
 	}
	else
	{
	
		$sql = "SELECT user_cs, regist_rp_cs FROM sync_rip where del_flg = 'f' and user_cs = '" . $callsign . "';";

 		$result = pg_query($dbh, $sql);
 		
		if (!$result) {
     			echo "Error in SQL query: " . pg_last_error() . "<br>";
		 }       
		else
		{

                        echo "<table cellspacing=0 cellpadding=0 border=1>";

                        echo "<tr bgcolor=##4C7D7E>";
                        echo "<td><font color=#ffffff><center>Registered Repeaters</center></font></td>"; 
                        echo "</tr>";
                        echo "<tr>";
                        echo "<td>";

			echo "<table width='100%' cellspacing=0 cellpadding=2 border=1>";
			echo "<tr bgcolor=#000000>";
			echo "<td><font color=#ffffff><center>Repeater</center></font></td>";
			echo "<td><font color=#ffffff><center>Terminal Count</center></font></td>";
			echo "<td><font color=#ffffff><cetner>Registration Page</center></font></td>";
			echo "<td><font color=#ffffff><center>DstarUsers Page</center></font></td>";
			echo "<td><font color=#ffffff><cetner>DstarInfo Page</center></font></td>";
			echo "</tr>";

			while ($row = pg_fetch_array($result)) {

				echo "<tr bgcolor=#ffffff>";
					
				$terms = termcount($dbh, $row[0], $row[1]);

				if ( $terms > 0 ) {
					echo "<td valign='middle'><center>" . $row[1] . "<font color=#ff0000>*</font></center></td>";
					echo "<td valign='middle'><center>" . $terms . "</center></td>";
					// echo "<td valign='middle'><center><a href=http://" . strtolower(trim($row[1])) . ".gw.ki4swy.org>Link</center></td>";
					echo "<td></td>";
					echo "<td valign='middle'><center><a href=http://www.dstarusers.org/viewrepeater.php?system=" . strtoupper(trim($row[1])) .">Link</center></td>";
					echo "<td valign='middle'><center><a href=http://apps.dstarinfo.com/repeater.aspx?Repeater=" . strtoupper(trim($row[1])) .">Link</center></td>";
				}
				else {
					echo "<td valign='middle'><center>" . $row[1] . "</center></td>";                                           
                                        echo "<td valign='middle'><center>" . $terms . "</center></td>";
                                        echo "<td valign='middle'><center><a href=http://" . strtolower(trim($row[1])) . ".gw.ki4swy.org>Link</center></td>";
                                        echo "<td valign='middle'><center><a href=http://www.dstarusers.org/viewrepeater.php?system=" . strtoupper(trim($row[1])) .">Link</center></td>";
					echo "<td valign='middle'><center><a href=http://apps.dstarinfo.com/Repeater.aspx?Repeater=" . strtoupper(trim($row[1])) .">Link</center></td>";
				}	
				echo "</tr>";
 			}

			echo "</table>";
				 
			echo "</td>";
			echo "</tr>";
			echo "<tr><td><font color=#ff0000>*</font> = Possible Home Gateway <br>(<b><font size=small>Where you would edit the below terminal information</font></b>)</td></tr>";

			echo "</table>";

		}

		pg_free_result($result);       


                $sql = "select target_cs, zonerp_cs, pc_hostname, last_mod_time from sync_mng where DEL_FLG = 'f' and user_cs = '" . $callsign . "'"; 

                $result = pg_query($dbh, $sql);

                if (!$result) {
                        echo "Error in SQL query: " . pg_last_error() . "<br>";
                 }
                else
                {

			echo "<br>";
			echo "<table cellspacing=0 cellpadding=0 border=1>";
			
			echo "<tr bgcolor=##4C7D7E>";
                        echo "<td><font color=#ffffff><center>Terminals Information</center></font></td>";
			echo "</tr>";
			echo "<tr>";
			echo "<td>";

                        echo "<table width='100%' cellspacing=0 cellpadding=2 border=1>";
			              
                        echo "<tr bgcolor=#000000>";      
                        echo "<td><font color=#ffffff><center>Terminal CS</center></font></td>";
			echo "<td><font color=#ffffff><center>Last RF RX</center></font></td>";
			echo "<td><font color=#ffffff><center>pcname</center></font></td>";
			echo "<td><font color=#ffffff><center>timestamp {utc}</center></font></td>";
                        echo "</tr>";

                        while ($row = pg_fetch_array($result)) {
				
				echo "<tr bgcolor=#ffffff>";
	                        echo "<td><font color=#000000><center>" . $row[0] . "</center></font></td>";
				echo "<td><font color=#000000><center>" . $row[1] . "</center></font></td>";
				echo "<td><font color=#000000><center>" . $row[2] . "</center></font></td>";
				echo "<td><font color=#000000><center>" . $row[3] . "</center></font></td>";
				echo "</tr>";
                        }

			echo "</table>";
			echo "</td>";
			echo "</tr>";
			echo "</table>";
                }

                pg_free_result($result);
	

	}       

	pg_close($dbh);
	

	
} 
else 
{
    echo "The callsign entered doesn't appear valid, only A-Z and 0-9 is allowed as valid input.";

}

echo "<hr>";

}

echo "<form name='input' action='index.php' method='post'>";
echo "callsign: <input type='text' name='callsign' />";
echo "<input type='submit' value='Lookup' />";
echo "</form>";
echo "Need to find a callsign of a pcname? try the new pcname <a href=findCSfromName.php>lookup</a> tool!";

echo "<BR><BR>";
echo "<font size=2 >";
echo "Links: ";
echo "<a href='http://status.ke5bms.com'>Status Page</a>";
echo " | ";
echo "<a href='http://www.dstarusers.org'>DstarUsers.org</a>";
echo " | ";
echo "<a href='http://www.dstarinfo.com'>DstarInfo.com</a>";
echo "</font>";

echo "<hr>";
echo "<font size=1><strong>&copy;2012-"; echo date("Y"); echo " - Dave Kleinatland - KE5BMS</strong></font><br>";
echo "<font size=1><strong>Original Codebase - &copy;2009-2012 - William Stillwell - KI4SWY</strong></font><br>";
echo "<hr>";

include("history.inc");

echo "</body></html>";

function termcount($dbconn, $user_cs, $zone_rp)
{

$sql = "select count(*) from sync_mng where del_flg = 'f' and user_cs = '" . $user_cs . "' and regist_rp_cs = '" . $zone_rp 
. "';";


$result = pg_query($dbconn, $sql);

$output = 0;

if (!$result) {
 $output = 0;
}
else
{
 $row = pg_fetch_array($result);
 $output = $row[0];
}

pg_free_result($result);

return $output;

}


?>
