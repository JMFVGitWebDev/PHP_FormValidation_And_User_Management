<?php
//This is a PHP script that, upon being sent a desired password for login purposes that said user creates on a dedicated front end sign-up webpage, assigns the password a secure hash,
//builds a Data Source Name (DSN) connection string based on the kind of DBMS that PHP is to attempt to connect to, and then inserts it into a database so that a separate yet //complementary PHP script can verify the password created by the user for future login attempts. An EmployeeID for the user is also generated as it serves as the unique idenitifier for //the user throughout the application's data model.

//Grab the desired username and password entered in from the user on the client sent to this PHP script
$LoginUsername = $_POST['LoginUsername'];    
$LoginPassword = $_POST['LoginPassword']; 

//First Name and Last Name are sent in as well to ultimately make an entry into the Employees table of this database
$FirstName = $_POST['FirstName'];    
$LastName = $_POST['LastName'];

//Database credentials are also essential to pass into this script to access the database properly for the sake of querying.
$HostName = $_POST['HostName'];
$DBUsername = $_POST['DBUsername']; 
$DBPassword = $_POST['DBPassword'];
$DBName = $_POST['DBName'];
$Port = $_POST['Port'];
$FilePathToDB = $_POST['FilePathToDB'];


//Also need the DBMS so that the DSN can be built properly to connect to the database.
$DBMS = $_POST['DBMS'];

//Also need the user role and department from the client in order to generate the EmployeeID as it will be the primary key of the table into which we are inserting this new login entry
$UserRole = $_POST['UserRole']; 
$Department = $_POST['Department'];
//Admin00024-7

//Initialize the EmployeeID to UserRole given that each EmployeeID begins with the user's role.
$EmployeeID = $UserRole;

//Create a dedicated variables for the database connection string to alleviate clumsiness and parsing difficulties when creating the PDO instance, and for the query that joins the 
//Employees and Department tables together for the sake of lookup which will help create a new and unique Employee ID for the new user.

//Different DBMS connect string creation capability was added to make the database connection process more flexibile in the event of a new DBMS for a given client becoming more
//favorable than MySQL for whatever reason, and to generally reduce the dependence on MySQL.

//First start with the base query (written for MySQL but subject to change based on DBMS in question)
$SelectEmployeesAndDepartmentsJoinQuery = "SELECT Employees.*, Departments.Code AS `Department Code` FROM Employees INNER JOIN Departments ON Employees.`Department Name` = Departments.Name WHERE Role = '$UserRole' AND `Department Name` = '$Department';";

if ($DBMS == "MySQL") {
    
    //Follow the MySQL syntax rules for DSN string creation
    $DataSourceNameString = "mysql:host=".$HostName.";port=".$Port.";dbname=".$DBName.";";
   
}

//Many DBMS's other than MySQL take double quotes as encasings for column names instead of backticks, so in the case of any of these other DBMS's being used, adjust the query //accordingly.
if ((in_array($DBMS, ['PostgreSQL', 'Oracle', 'SQLite(File-Based)', 'SQLite(In-Memory)', 'SQLServer'], true))) {
    
    $SelectEmployeesAndDepartmentsJoinQuery = str_replace('`','"', $SelectEmployeesAndDepartmentsJoinQuery);
    
    //Follow the syntax rules for each specific type of DBMS for DSN string creation
    
    if ($DBMS == "PostgreSQL") {
        
         $DataSourceNameString = "pgsql:host=".$HostName.";port=".$Port.";dbname=".$DBName.";user=".$DBUsername.";password=".$DBPassword.";";
        
    }
    
    if ($DBMS == "Oracle") {
        
         $DataSourceNameString = "oci:dbname=//".$HostName.":".$Port."/".$DBName; 
         					
        
    } 
    
    if ($DBMS == "SQLite(File-Based)") {
        
           $DataSourceNameString = "sqlite:/".$FilePathToDB.$DBName;
         					
        
    } 
    
    if ($DBMS == "SQLite(In-Memory)") {
        
           $DataSourceNameString = "sqlite::memory:";
         					
        
    } 
    
    if ($DBMS == "SQLServer") {
        
           $DataSourceNameString = "sqlsrv:Server=".$HostName.",".$Port.";Database=".$DBName;
         					
        
    } 
   
    
   
   
}

//Connect to the database using PDO to accommodate any of the DBMS's included in the collection of if statements above that could be specified as the DBMS to use by data sent into this
//script from the signup page.

//Use a try-catch block to account for any errors that may arise.
try {
    $PHPDataObjectsSelectConnectionInstance = new PDO($DataSourceNameString, $DBUsername, $DBPassword, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);

    //Use select query created just up above
    $SelectEmployeesAndDepartmentsJoinQueryStatementToExecute = $PHPDataObjectsSelectConnectionInstance->prepare($SelectEmployeesAndDepartmentsJoinQuery);

    // Execute the query
    $SelectEmployeesAndDepartmentsJoinQueryStatementToExecute->execute([]);

    //Because the client has issued a limit of 10,000 employees per position in every department, we calculate the number of digits that the count of previous employees of the same
    //role and department so that we know how many 0's to add in front of the number that this new employee entry is in terms of entries in the table in the same role in the same
    //department.
    $NumberOfDigitsFromJoinQuery = strlen(strval($SelectEmployeesAndDepartmentsJoinQueryStatementToExecute->rowCount() + 1));
    
    //Loop down from 5 0's because 10,000 takes up 5 decimal places and based on how many digits this new number takes up there will need to be a certain number of 0's added in front
    //of the new number in order to accurately create this component of the EmployeeID. For example, if this were the 10th employee added in his or her role in the same department, then 
    //3 0's need to be added in front of it so that this part of the Employee ID reads: '00010'.
    for ($i = 5; $i > $NumberOfDigitsFromJoinQuery; $i--) { 

    	$EmployeeID = $EmployeeID."0";
    
	}

    //Now add the number that the new employee would be at his or her new role and department to the end of the Employee ID.
	$EmployeeID = $EmployeeID.($SelectEmployeesAndDepartmentsJoinQueryStatementToExecute->rowCount() + 1);

    //Finally, add a dash followed by the department code found in the Departments table (hence the join with the Employees table in the query) that the employee will be working in to 	//complete the Employee ID.
	$Row = $SelectEmployeesAndDepartmentsJoinQueryStatementToExecute->fetch();


	$EmployeeID = $EmployeeID."-".$Row['Department Code'];
    
   

} catch (PDOException $PHPDataObjectsException) {
    echo "Database error: " . $PHPDataObjectsException->getMessage();
}


//Create the secure password hash.
$SecurePasswordHash = password_hash($LoginPassword, PASSWORD_DEFAULT);




//Use a try-catch block to account for any errors that may arise.
try {
    $PHPDataObjectsConnectionInstance = new PDO($DataSourceNameString, $DBUsername, $DBPassword, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
	
    
    //Usernames CANNOT be identical to those of previously entered logins. Thus, we compare the UserLogins table usernames with the username candidate generated by the user on the
    //signup page to determine whether or not we have a username that has already been taken.
    $SelectUsernameFromUserLoginsQuery = "SELECT Username from UserLogins;";
    $SelectUsernameFromUserLoginsStatementToExecute = $PHPDataObjectsConnectionInstance->prepare($SelectUsernameFromUserLoginsQuery);
    
    $SelectUsernameFromUserLoginsStatementToExecute->execute([]);
    
    $UserLoginsUsernameArray = $SelectUsernameFromUserLoginsStatementToExecute->fetchAll(PDO::FETCH_ASSOC);

	
	foreach ($UserLoginsUsernameArray as $UsernameToCompare) {
        
        if ($UsernameToCompare['Username'] == $LoginUsername) {
            
            //Communicate error message and promptly stop all processing from here on out.
           	echo 'ERROR: Username is already taken. Please try another username.';
            exit();
        }
    	
	}
    
    
    //Build insertion query for new login entry
    $InsertNewLoginEntryQuery = "INSERT INTO UserLogins (Username, Password, PasswordHash, EmployeeID) VALUES (:username, :password, :password_hash, :employeeid)";
    $InsertionNewLoginQueryStatementToExecute = $PHPDataObjectsConnectionInstance->prepare($InsertNewLoginEntryQuery);

    //Execute the query that we just built by assigning desirable values to each corresponding field
    $InsertionNewLoginQueryStatementToExecute->execute([
        ':username'      => $LoginUsername,
        ':password'		 => $LoginPassword,
        ':password_hash' => $SecurePasswordHash,
        ':employeeid'    => $EmployeeID
        
        
    ]);
    
    //We must also add the new user to the Employees table as well.
    
    //Once again, account for the DBMS you are using by managing SQL syntax accordingly
    if ($DBMS == "MySQL") {
    
    	$InsertNewEmployeeEntryQuery = "INSERT INTO Employees (`First Name`, `Last Name`, `Department Name`, Role, EmployeeID) VALUES (:firstname, :lastname, :departmentname, :role, :employeeid)";
   
	}

	if ((in_array($DBMS, ['PostgreSQL', 'Oracle', 'SQLite(File-Based)', 'SQLite(In-Memory)', 'SQLServer'], true))) {
        
        $InsertNewEmployeeEntryQuery = str_replace('`','"', $InsertNewEmployeeEntryQuery);
        
        
    }
    
    $InsertionNewEmployeeQueryStatementToExecute = $PHPDataObjectsConnectionInstance->prepare($InsertNewEmployeeEntryQuery);

    //Execute the query that we just built by assigning desirable values to each corresponding field
    $InsertionNewEmployeeQueryStatementToExecute->execute([
        ':firstname'      => $FirstName,
        ':lastname'		  => $LastName,
        ':departmentname' => $Department,
        ':role'           => $UserRole,
        ':employeeid'     => $EmployeeID
        
        
    ]);

    //Alert the client of succesful new login entry!
    echo "New user has been registered and saved to database successfully!";

} catch (PDOException $PHPDataObjectsException) {
    echo "Database error: " . $PHPDataObjectsException->getMessage();
}
    
 
?>
