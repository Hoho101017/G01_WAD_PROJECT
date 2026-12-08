
<?php
include("includes/db_connect.php");
?>



<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
</head>
<body>

   <form action=<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?> method="post">

    <div class ="card">
       <h1>Log In</h1>
            <label> Email </label><br>
            <input type ="text" name="email"><br>
            <label>Password</label><br>
            <input type="password" name="password" ><br>
            <input type="submit" value="Log in">

            <p align="center"> No account? <a href ="shared/signup.php">Sign Up</a> <br> </p>
       </div>

       <p align="center">or</p></br>
      
      <div style="text-align: center;">
       <a href="shared/services.php" class="button">Continue as Public User</a>
      </div>


    </form>
  

    
</body>
</html>


