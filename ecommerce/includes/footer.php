
</main>
<style>
    
/* =========================================
   BREW & BRINE - MINIMAL VERDURE STYLE FOOTER
========================================= */

.bb-verdure-footer {
    position: relative;
    width: 100%;
    min-height: 725px;
    background: #f1f1ef;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 90px 20px 115px;
    box-sizing: border-box;
    font-family: 'Jost', sans-serif;
    color: #252525;
}

.bb-footer-content {
    width: 100%;
    max-width: 650px;
    margin: 0 auto;
    text-align: center;
}

/* Brand */

.bb-footer-brand {
    display: flex;
    flex-direction: column;
    align-items: center;
    margin-bottom: 68px;
}

.bb-footer-leaf {
    font-size: 65px;
    color: #9baa75;
    margin-bottom: 15px;
    transform: rotate(-15deg);
    transition: transform .4s ease;
}

.bb-footer-brand:hover .bb-footer-leaf {
    transform: rotate(10deg) scale(1.08);
}

.bb-footer-brand h2 {
    font-family: 'Jost', sans-serif;
    font-size: 34px;
    font-weight: 400;
    letter-spacing: 3px;
    color: #171717;
    margin: 0;
}

/* Address and Phone */

.bb-footer-contact {
    margin-bottom: 65px;
}

.bb-footer-contact p {
    font-size: 20px;
    font-weight: 300;
    line-height: 1.8;
    margin: 0;
    color: #252525;
}

/* Social Icons */

.bb-footer-social {
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 42px;
    margin-bottom: 70px;
}

.bb-footer-social a {
    color: #9baa75;
    font-size: 27px;
    text-decoration: none;
    transition: all .3s ease;
}

.bb-footer-social a:hover {
    color: #35432e;
    transform: translateY(-5px);
}

/* Copyright */

.bb-footer-copyright {
    font-size: 16px;
    font-weight: 300;
    color: #303030;
    letter-spacing: .2px;
}

/* Back to Top */

.bb-back-to-top {
    position: absolute;
    right: 12px;
    bottom: 12px;
    width: 64px;
    height: 64px;
    border: 1px solid #9baa75;
    background: transparent;
    color: #9baa75;
    display: flex;
    justify-content: center;
    align-items: center;
    font-size: 21px;
    cursor: pointer;
    transition: all .3s ease;
}

.bb-back-to-top:hover {
    background: #9baa75;
    color: #fff;
}

/* Responsive */

@media (max-width: 768px) {
    .bb-verdure-footer {
        min-height: 620px;
        padding: 75px 20px 100px;
    }

    .bb-footer-brand {
        margin-bottom: 55px;
    }

    .bb-footer-leaf {
        font-size: 55px;
    }

    .bb-footer-brand h2 {
        font-size: 28px;
    }

    .bb-footer-contact {
        margin-bottom: 50px;
    }

    .bb-footer-contact p {
        font-size: 17px;
    }

    .bb-footer-social {
        gap: 30px;
        margin-bottom: 55px;
    }

    .bb-footer-social a {
        font-size: 23px;
    }

    .bb-footer-copyright {
        font-size: 13px;
    }

    .bb-back-to-top {
        width: 50px;
        height: 50px;
        font-size: 17px;
    }
}

@media (max-width: 400px) {
    .bb-footer-social {
        gap: 23px;
    }

    .bb-footer-brand h2 {
        font-size: 25px;
    }

    .bb-footer-contact p {
        font-size: 15px;
    }
}

</style>
<footer class="bb-verdure-footer">

    <div class="bb-footer-content">

        <!-- Brand Logo -->
        <div class="bb-footer-brand">
            <i class="fa-solid fa-leaf bb-footer-leaf"></i>
            <h2>Assam's flavours</h2>
        </div>

        <!-- Address and Phone -->
        <div class="bb-footer-contact">
            <p>Gandhi Basti, Guwahati, Assam</p>
            <p>+91 98765 43210</p>
        </div>

        <!-- Social Media Icons -->
        <div class="bb-footer-social">

            <a href="#" aria-label="Facebook">
                <i class="fa-brands fa-facebook-f"></i>
            </a>

            <a href="#" aria-label="YouTube">
                <i class="fa-brands fa-youtube"></i>
            </a>

            <a href="#" aria-label="Twitter">
                <i class="fa-brands fa-x-twitter"></i>
            </a>

            <a href="#" aria-label="Instagram">
                <i class="fa-brands fa-instagram"></i>
            </a>

            <a href="#" aria-label="LinkedIn">
                <i class="fa-brands fa-linkedin"></i>
            </a>

        </div>

        <!-- Copyright -->
        <div class="bb-footer-copyright">
            © <?= date('Y') ?> Assam's flavours. All Rights Reserved.
        </div>

    </div>

    <!-- Back to Top -->
    <button type="button" class="bb-back-to-top" id="bbBackToTop"
            aria-label="Back to top">
        <i class="fa-solid fa-chevron-up"></i>
    </button>

</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= url('assets/js/app.js') ?>"></script>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const backToTop = document.getElementById('bbBackToTop');

    if (backToTop) {
        backToTop.addEventListener('click', function () {
            window.scrollTo({
                top: 0,
                behavior: 'smooth'
            });
        });
    }
});
</script>

</body>
</html>
