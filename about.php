<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>About Us Page with Animations</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <style>
    body {
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
      margin: 0;
      padding: 0;
      background-color: #fff;
      color: #333;
      overflow-x: hidden;
    }

    .section {
      padding: 60px 20px;
      max-width: 1200px;
      margin: 0 auto;
    }

    .section-flex {
      display: flex;
      align-items: center;
      justify-content: space-between;
      flex-wrap: wrap;
      gap: 40px;
    }

    .section-text {
      flex: 1 1 45%;
    }

    .section-text h2 {
      font-size: 28px;
      margin-bottom: 15px;
      color: #14233c;
    }

    .section-text p {
      font-size: 16px;
      color: #4a4a4a;
      line-height: 1.6;
    }

    .section-img {
      flex: 1 1 45%;
      opacity: 0;
      transform: translateX(100px);
      animation: slideInRight 1s forwards;
    }

    .section-img img {
      width: 100%;
      height: auto;
      border-radius: 10px;
    }

    .from-left {
      transform: translateX(-100px);
      animation: slideInLeft 1s forwards;
    }

    @keyframes slideInLeft {
      to {
        transform: translateX(0);
        opacity: 1;
      }
    }

    @keyframes slideInRight {
      to {
        transform: translateX(0);
        opacity: 1;
      }
    }

    @media (max-width: 768px) {
      .section-flex {
        flex-direction: column;
      }

      .section-text,
      .section-img {
        flex: 1 1 100%;
      }
    }
    .navbar {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 1rem 2rem;
  background: #fff;
  border-bottom: 1px solid #ddd;
  flex-wrap: wrap;
}
.navbar ul {
  list-style: none;
  display: flex;
  gap: 20px;
  align-items: center;
  margin: 0;
  padding: 0;
}
.navbar li {
  display: flex;
  align-items: center;
}
.navbar a {
  text-decoration: none;
  color: #333;
  font-weight: 500;
  padding: 0 5px;
  transition: color 0.2s;
}
.navbar a:hover {
  color: #e91e63;
}
.separator {
  width: 1px;
  height: 18px;
  background-color: #999;
  margin: 0 10px;
}
.logo {
  font-family: 'Great Vibes', cursive;
  font-size: 2.5rem;
  color: #333;
}
.navbar img.logo-img {
  height: 40px;
  margin: 0 10px;
  width: auto;
  border-radius: 5px;
  object-fit: contain;
}
.consult-btn {
  background: #e91e63;
  color: #fff;
  padding: 0.7rem 1.4rem;
  border: none;
  border-radius: 30px;
  font-weight: bold;
  cursor: pointer;
  transition: background 0.3s ease;
  font-size: 1rem;
  margin-left: 20px;
}
.consult-btn:hover {
  background: #c2185b;
}
@media (max-width: 900px) {
  .navbar {
    flex-direction: column;
    align-items: stretch;
    padding: 1rem;
  }
  .navbar ul {
    flex-wrap: wrap;
    gap: 10px;
    justify-content: center;
    margin-top: 10px;
  }
  .consult-btn {
    margin: 10px auto 0 auto;
    display: block;
  }
}
  </style>
</head>
<body>
<!-- Navbar Section Start -->
<div class="navbar">
  <div class="logo">Twilight Events</div>
  <ul>
    <li><a href="index.php">Home</a></li>
    <div class="separator"></div>
    <li><a href="about.php">About</a></li>
    <div class="separator"></div>
    <li><a href="service.html">Services</a></li>
    <img src="festlogo.jpg" alt="Logo" class="logo-img" style="height:100px; width:50px;"/>
    <div class="separator"></div>
    <li><a href="portfolio.html">Portfolio</a></li>
    <div class="separator"></div>
    <li><a href="venue.php">Venue</a></li>
    <div class="separator"></div>
    <li><a href="package.php">Package</a></li>
  </ul>
  <button class="consult-btn" onclick="window.location.href='contact.html'">BOOK A CONSULT</button>
</div>
<!-- Navbar Section End -->

  <!-- About Us Section -->
  <div class="section">
    <div class="section-flex">
      <div class="section-text">
        <h2>Know Us</h2>
        <p>"We are a team of passionate and dedicated event planners with a keen eye for detail and a love for bringing visions to life."
"With years of experience in crafting unforgettable events, we pride ourselves on our expertise and commitment to exceeding your expectations."</p>
      </div>
      <div class="section-img from-left">
        <img src="about.jpg" alt="Team Photo">
      </div>
    </div>
  </div>

  <!-- Mission Section -->
  <div class="section" style="background-color: #f9f9f9;">
    <div class="section-flex">
      <div class="section-img">
        <img src="event.jpg" alt="Grow Better Office">
      </div>
      <div class="section-text">
        <h2>Our Mission: Make Your Special Ocassion Memorable and Wonderful</h2>
        <p>"We are a team of passionate and dedicated event planners with a keen eye for detail and a love for bringing visions to life."
"With years of experience in crafting unforgettable events, we pride ourselves on our expertise and commitment to exceeding your expectations."</p>
      </div>
    </div>
  </div>

</body>
</html>
