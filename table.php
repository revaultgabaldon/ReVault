<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Task Management</title>
    <link rel="stylesheet" href="sample.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
       
</head>
<body>
 
 
<header class="header">
        <div class="logo-container">
            <img src="neust_logo-1.png" class="logo">
            <h1 class="site-title">ReVault</h1>
        </div>
    </header>
  

    <nav class="navbar">
        <a href="revault.php">Home</a>
        <a href="comlist.html">Communities & Collections</a>
        <div class="dropdown">
            <a href="#" class="dropbtn">Browse ▾</a>
            <div class="dropdown-menu">
                <a href="#">By Title</a>
                <a href="#">By Issue Date</a>
                <a href="#">By Author</a>
                <a href="#">By Subject</a>
            </div>
        </div>
    </nav>


<div class="container">
    <div class="task-container">
        <h3 class="text-center">Task Management</h3>
        <button class="btn btn-success mb-3">Create Task</button>
        <table class="table table-bordered text-center">
            <thead class="table-dark">
                <tr>
                    <th>#</th>
                    <th>Title</th>
                    <th>Description</th>
                    <th>Assigned To</th>
                    <th>Due Date</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>1</td>
                    <td>null</td>
                    <td>null</td>
                    <td>null</td>
                    <td>null</td>
                    <td>null</td>
                    <td class="d-flex justify-content-center gap-2">
                        <a href="edit.php?id=1" class="btn btn-primary btn-sm px-3">Edit</a>
                        <a href="delete.php?id=1" class="btn btn-danger btn-sm px-3" onclick="return confirm('Are you sure?');">Delete</a>
                    </td>

                </tr>
                <tr>
                    <td>2</td>
                    <td>null</td>
                    <td>null</td>
                    <td>null</td>
                    <td>null</td>
                    <td>null</td>
                    <td class="d-flex justify-content-center gap-2">
                        <a href="edit.php?id=1" class="btn btn-primary btn-sm px-3">Edit</a>
                        <a href="delete.php?id=1" class="btn btn-danger btn-sm px-3" onclick="return confirm('Are you sure?');">Delete</a>
                    </td>

                </tr>
            </tbody>
        </table>
    </div>
</div>

<footer class="footer">
    <p>&copy; 2025 NEUST Gabaldon Repository. All rights reserved.</p>
</footer>

</body>
</html>