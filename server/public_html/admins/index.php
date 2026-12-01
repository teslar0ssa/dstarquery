<?php

echo "<html>";

echo "<style type='text/css'>";

echo "BODY { scrollbar-base-color: #99CCFF ; scrollbar-arrow-color: white;scrollbar-DarkShadow-Color: blue; font-family: Verdana, Tahoma; font-size: 20px; }";

echo "table { font-family: Verdana, Tahoma; font-size: 15px; margin-top: 0px; margin-right: 0px; margin-bottom: 0px; margin-left: 0px;padding-top: 0px;padding-right: 0px;padding-bottom: 0px;padding-left: 0px;}";

echo "</STYLE>";



echo "<title>D-Star Information Query Results Beta Version</title><body>";


echo "This system accesses a hourly replicated dstar gateway database.";

echo "<br><font color=red><b>This is admin only use, do not hotlink!</b></font>";

echo "<hr>";


$callsign = trim($_POST["callsign"]);
$referer = $_SERVER["HTTP_REFERER"];


if ($callsign != "") {

if (preg_match("/^([A-Za-z0-9])*$/", $callsign))
{

	$callsign = strtoupper($callsign);

	echo "The callsign you have entered is: <font color=#0000ff>" . $callsign . "</font><br>";

	echo "<br>Information about this callsign:<br>";
	
	$dbh = pg_connect("host=localhost dbname=dstar_global user=postgres");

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
                        echo "<td><font color=#ffffff><center>Registerd Repeaters</center></font></td>"; 
                        echo "</tr>";
                        echo "<tr>";
                        echo "<td>";

			echo "<table width='100%' cellspacing=0 cellpadding=0 border=1>";
			echo "<tr bgcolor=#000000>";
			echo "<td><font color=#ffffff><center>Repeater</center></font></td>";
			echo "<td><font color=#ffffff><center>Terminal Count</center></font></td>";
			echo "</tr>";

			while ($row = pg_fetch_array($result)) {

				echo "<tr bgcolor=#ffffff>";
					
				$terms = termcount($dbh, $row[0], $row[1]);

				if ( $terms > 0 ) {
					echo "<td valign='middle'><center>" . getgip($dbh,$row[1]) . "<font color=#ff0000>*</font></center></td>";
					echo "<td valign='middle'><center>" . $terms . "</center></td>";
				}
				else {
					echo "<td valign='middle'><center>" . getgip($dbh,$row[1]) . "</center></td>";                                           
                                        echo "<td valign='middle'><center>" . $terms . "</center></td>";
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
			echo "<table cellspacing=0 cellpadding=1 border=1>";
			
			echo "<tr bgcolor=##4C7D7E>";
                        echo "<td><font color=#ffffff><center>Terminals Information</center></font></td>";
			echo "</tr>";
			echo "<tr>";
			echo "<td>";

                        echo "<table width='100%' cellspacing=0 cellpadding=1 border=1>";
			

              
                        echo "<tr bgcolor=#000000>";      
                        echo "<td><font color=#ffffff><center>Terminal CS</center></font></td>";
			echo "<td><font color=#ffffff><center>Last TX On</center></font></td>";
			echo "<td><font color=#ffffff><center>pcname</center></font></td>";
			echo "<td><font color=#ffffff><center>timestamp {utc}</center></font></td>";
                        echo "</tr>";

                        while ($row = pg_fetch_array($result)) {
				
				echo "<tr bgcolor=#ffffff>";
	                        echo "<td><font color=#000000><center>" . $row[0] . "</center></font></td>";
				echo "<td><font color=#000000><center>" . getgip($dbh,$row[1]) . "</a></center></font></td>";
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

echo "Enter the callsign you want information about:";
echo "<form name='input' action='index.php' method='post'>";
echo "Callsign: <input type='text' name='callsign' />";
echo "<input type='submit' value='Lookup' />";
echo "</form>";
echo "<BR><BR><BR>";
echo "<font size=2 >";
echo "Links of Interest:<br>";
echo "<a href='http://www.dstarusers.org'>DstarUsers.org</a>";
echo "<br>";
echo "<a href='http://www.dstarinfo.com'>DstarInfo.com</a>";
echo "<br>";
echo "<a href='http://www.florida-dstar.info'>FloridaDstar.info</a>";
echo "</font>";
echo "<HR><font size=1 ><strong>Copyright 2009 - William Stillwell - KI4SWY</strong></font>";
echo "<hr>";
echo "<font size=1 >";
echo "Revision History<br>";
echo "10/06/2009 - Fixed some html errors, added some color... <br>";
echo "10/06/2009 - Callsign can now have leading & tailing spaces..<br>";
echo "07/31/2009 - Initial Release.<br>";
echo "</font>";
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



function getgip($dbconn, $gwcallsign)
{


$sql = "select zonerp_ipaddr from sync_gip where zonerp_cs = '" . $gwcallsign . "' limit 1";


$result = pg_query($dbconn, $sql);

$output = "";             

if (!$result) {
 $output = $gwcallsign;
}
else
{                
 $row = pg_fetch_array($result);
 $output = "<a href='https://" . $row[0] . "/Dstar.do' target='_blank'>" . $gwcallsign . "</a>";
}

pg_free_result($result);

return $output;

}



?>
