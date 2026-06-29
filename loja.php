<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Cotec - Tecnologia que simplifica seu dia</title>
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'%3E%3Crect width='100' height='100' rx='20' fill='%232196F3'/%3E%3Cpath d='M25 70V30h10v40H25zm20-25h30v10H45v-25h30v10H55v5z' fill='white'/%3E%3C/svg%3E">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        html {
            overflow-x: hidden;
            scrollbar-width: none;
            -ms-overflow-style: none;
        }

        html::-webkit-scrollbar {
            display: none;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background-color: #ffffff;
            color: #1a1a1a;
            line-height: 1.6;
            overflow-x: hidden;
            width: 100%;
            max-width: 100vw;
        }

        /* Animations */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        @keyframes slideInRight {
            from { transform: translateX(100%); }
            to { transform: translateX(0); }
        }

        @keyframes slideInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes scaleIn {
            from {
                opacity: 0;
                transform: scale(0.95);
            }
            to {
                opacity: 1;
                transform: scale(1);
            }
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-100%);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes checkmark {
            0% {
                stroke-dashoffset: 100;
            }
            100% {
                stroke-dashoffset: 0;
            }
        }

        @keyframes circleGrow {
            0% {
                transform: scale(0);
                opacity: 0;
            }
            50% {
                opacity: 1;
            }
            100% {
                transform: scale(1);
                opacity: 1;
            }
        }

        @keyframes confetti {
            0% {
                transform: translateY(0) rotate(0deg);
                opacity: 1;
            }
            100% {
                transform: translateY(400px) rotate(720deg);
                opacity: 0;
            }
        }

        .animate-fade-in-up {
            animation: fadeInUp 0.6s ease-out forwards;
        }

        .animate-delay-1 { animation-delay: 0.1s; opacity: 0; }
        .animate-delay-2 { animation-delay: 0.2s; opacity: 0; }
        .animate-delay-3 { animation-delay: 0.3s; opacity: 0; }
        .animate-delay-4 { animation-delay: 0.4s; opacity: 0; }
        .animate-delay-5 { animation-delay: 0.5s; opacity: 0; }

        /* Header */
        .header {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            background: #ffffff;
            z-index: 100;
            padding: 16px 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .logo {
            font-size: 24px;
            font-weight: 700;
            color: #2196F3;
            text-decoration: none;
        }

        .nav-desktop {
            display: none;
            gap: 32px;
        }

        .nav-desktop a {
            color: #666;
            text-decoration: none;
            font-size: 15px;
            font-weight: 500;
            transition: color 0.2s;
        }

        .nav-desktop a:hover {
            color: #2196F3;
        }

        .header-actions {
            display: flex;
            align-items: center;
            gap: 16px;
        }

        .icon-btn {
            background: none;
            border: none;
            cursor: pointer;
            padding: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #333;
            transition: color 0.2s;
        }

        .icon-btn:hover {
            color: #2196F3;
        }

        .cart-btn {
            position: relative;
        }

        .cart-badge {
            position: absolute;
            top: 0;
            right: 0;
            background: #2196F3;
            color: white;
            font-size: 10px;
            font-weight: 600;
            width: 16px;
            height: 16px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .cart-badge.hidden {
            display: none;
        }

        .menu-btn {
            display: flex;
        }

        /* Hero Section */
        .hero {
            padding: 100px 24px 60px;
            background: linear-gradient(180deg, #e8f4fc 0%, #f0f8ff 50%, #ffffff 100%);
            position: relative;
            overflow: hidden;
            min-height: 400px;
        }

        .hero-circle-1 {
            position: absolute;
            top: -100px;
            right: -100px;
            width: 400px;
            height: 400px;
            background: rgba(33, 150, 243, 0.08);
            border-radius: 50%;
        }

        .hero-circle-2 {
            position: absolute;
            bottom: -50px;
            right: -50px;
            width: 200px;
            height: 200px;
            background: rgba(33, 150, 243, 0.1);
            border-radius: 50%;
        }

        .hero-content {
            position: relative;
            z-index: 1;
            max-width: 600px;
        }

        .hero-tag {
            color: #2196F3;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 16px;
        }

        .hero-title {
            font-size: 32px;
            font-weight: 700;
            color: #1a1a1a;
            line-height: 1.2;
            margin-bottom: 16px;
        }

        .hero-title span {
            color: #2196F3;
        }

        .hero-description {
            color: #666;
            font-size: 15px;
            margin-bottom: 32px;
            max-width: 350px;
        }

        .btn-primary {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: #2196F3;
            color: white;
            padding: 14px 28px;
            border-radius: 50px;
            text-decoration: none;
            font-weight: 600;
            font-size: 14px;
            border: none;
            cursor: pointer;
            transition: background 0.2s, transform 0.2s;
        }

        .btn-primary:hover {
            background: #1976D2;
            transform: translateY(-2px);
        }

        /* Products Section */
        .products-section {
            padding: 60px 24px;
            max-width: 1200px;
            margin: 0 auto;
        }

        .section-title {
            font-size: 24px;
            font-weight: 700;
            color: #1a1a1a;
            margin-bottom: 24px;
        }

        /* Filter Tabs */
        .filter-tabs {
            display: flex;
            gap: 8px;
            margin-bottom: 32px;
            flex-wrap: wrap;
        }

        .filter-tab {
            padding: 10px 20px;
            border-radius: 50px;
            border: 1px solid #e0e0e0;
            background: white;
            color: #666;
            font-size: 14px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.2s;
        }

        .filter-tab:hover {
            border-color: #2196F3;
            color: #2196F3;
        }

        .filter-tab.active {
            background: #2196F3;
            color: white;
            border-color: #2196F3;
        }

        /* Products Grid */
        .products-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 16px;
        }

        .product-card {
            background: #f8fafc;
            border-radius: 16px;
            overflow: hidden;
            cursor: pointer;
            transition: transform 0.2s, box-shadow 0.2s;
            border: 1px solid #f0f0f0;
        }

        .product-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 40px rgba(0, 0, 0, 0.08);
        }

        .product-image {
            width: 100%;
            aspect-ratio: 1;
            object-fit: contain;
            padding: 20px;
            background: #f8fafc;
        }

        .product-info {
            padding: 16px;
            background: white;
        }

        .product-category {
            color: #888;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 4px;
        }

        .product-name {
            font-size: 14px;
            font-weight: 600;
            color: #1a1a1a;
            margin-bottom: 4px;
        }

        .product-price {
            color: #2196F3;
            font-size: 14px;
            font-weight: 700;
        }

        /* Footer */
        .footer {
            background: #f8fafc;
            padding: 48px 24px 24px;
            margin-top: 60px;
            border-top: 1px solid #eee;
        }

        .footer-content {
            max-width: 1200px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: 1fr;
            gap: 32px;
        }

        .footer-brand .logo {
            margin-bottom: 12px;
            display: inline-block;
        }

        .footer-brand p {
            color: #666;
            font-size: 14px;
            max-width: 280px;
        }

        .footer-links {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 24px;
        }

        .footer-column h4 {
            font-size: 14px;
            font-weight: 600;
            color: #1a1a1a;
            margin-bottom: 16px;
        }

        .footer-column a {
            display: block;
            color: #666;
            text-decoration: none;
            font-size: 14px;
            margin-bottom: 8px;
            transition: color 0.2s;
        }

        .footer-column a:hover {
            color: #2196F3;
        }

        .footer-bottom {
            max-width: 1200px;
            margin: 32px auto 0;
            padding-top: 24px;
            border-top: 1px solid #e0e0e0;
            text-align: center;
            color: #888;
            font-size: 13px;
        }

        /* Product Modal */
        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.5);
            z-index: 200;
            display: none;
            align-items: center;
            justify-content: center;
            padding: 20px;
            overflow: hidden;
        }

        .modal-overlay.active {
            display: flex;
            animation: fadeIn 0.2s ease-out;
        }

        .modal {
            background: white;
            border-radius: 20px;
            width: 100%;
            max-width: 500px;
            max-height: 90vh;
            overflow-y: auto;
            position: relative;
            animation: scaleIn 0.3s ease-out;
            scrollbar-width: none;
            -ms-overflow-style: none;
        }

        .modal::-webkit-scrollbar {
            display: none;
        }

        .modal-close {
            position: absolute;
            top: 16px;
            right: 16px;
            background: white;
            border: 1px solid #e0e0e0;
            border-radius: 50%;
            width: 36px;
            height: 36px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            z-index: 10;
            transition: background 0.2s;
        }

        .modal-close:hover {
            background: #f5f5f5;
        }

        .modal-image {
            width: 100%;
            aspect-ratio: 1;
            object-fit: contain;
            background: linear-gradient(180deg, #e8f4fc 0%, #f8fafc 100%);
            padding: 40px;
        }

        .modal-content {
            padding: 24px;
        }

        .modal-category {
            color: #888;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 8px;
        }

        .modal-title {
            font-size: 22px;
            font-weight: 700;
            color: #1a1a1a;
            margin-bottom: 8px;
        }

        .modal-price {
            color: #2196F3;
            font-size: 20px;
            font-weight: 700;
            margin-bottom: 16px;
        }

        .modal-description {
            color: #666;
            font-size: 14px;
            line-height: 1.6;
            margin-bottom: 24px;
        }

        .quantity-selector {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 24px;
        }

        .quantity-label {
            color: #666;
            font-size: 14px;
            margin-right: 8px;
        }

        .quantity-btn {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            border: 1px solid #e0e0e0;
            background: white;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            font-size: 18px;
            color: #333;
            transition: all 0.2s;
        }

        .quantity-btn:hover {
            background: #f5f5f5;
            border-color: #2196F3;
            color: #2196F3;
        }

        .quantity-value {
            width: 40px;
            text-align: center;
            font-size: 16px;
            font-weight: 600;
        }

        .add-to-cart-btn {
            width: 100%;
            padding: 16px;
            background: #2196F3;
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: background 0.2s;
        }

        .add-to-cart-btn:hover {
            background: #1976D2;
        }

        /* Cart Sidebar */
        .cart-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.5);
            z-index: 200;
            display: none;
            overflow: hidden;
        }

        .cart-overlay.active {
            display: block;
            animation: fadeIn 0.2s ease-out;
        }

        .cart-sidebar {
            position: fixed;
            top: 0;
            right: -100%;
            width: 100%;
            max-width: 400px;
            height: 100%;
            background: white;
            z-index: 201;
            display: flex;
            flex-direction: column;
            transition: right 0.3s ease-out;
            overflow: hidden;
        }

        .cart-sidebar.active {
            right: 0;
        }

        .cart-header {
            padding: 20px 24px;
            border-bottom: 1px solid #f0f0f0;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-shrink: 0;
        }

        .cart-header-title {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 18px;
            font-weight: 600;
            color: #1a1a1a;
        }

        .cart-header-title svg {
            color: #2196F3;
        }

        .cart-count {
            color: #888;
            font-weight: 400;
        }

        .cart-close {
            background: none;
            border: none;
            cursor: pointer;
            padding: 8px;
            color: #666;
        }

        .cart-items {
            flex: 1;
            overflow-y: auto;
            padding: 16px 24px;
            scrollbar-width: none;
            -ms-overflow-style: none;
        }

        .cart-items::-webkit-scrollbar {
            display: none;
        }

        .cart-empty {
            text-align: center;
            padding: 60px 20px;
            color: #888;
        }

        .cart-item {
            display: flex;
            gap: 16px;
            padding: 16px;
            background: #f8fafc;
            border-radius: 12px;
            margin-bottom: 12px;
        }

        .cart-item-image {
            width: 60px;
            height: 60px;
            object-fit: contain;
            background: white;
            border-radius: 8px;
            padding: 8px;
            flex-shrink: 0;
        }

        .cart-item-info {
            flex: 1;
            min-width: 0;
        }

        .cart-item-category {
            color: #888;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .cart-item-name {
            font-size: 14px;
            font-weight: 600;
            color: #1a1a1a;
            margin-bottom: 4px;
        }

        .cart-item-price {
            color: #2196F3;
            font-size: 14px;
            font-weight: 700;
        }

        .cart-item-actions {
            display: flex;
            align-items: center;
            gap: 4px;
            margin-top: 8px;
        }

        .cart-qty-btn {
            width: 28px;
            height: 28px;
            border-radius: 50%;
            border: none;
            background: #e0e0e0;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            font-size: 14px;
            color: #333;
            transition: background 0.2s;
        }

        .cart-qty-btn:hover {
            background: #d0d0d0;
        }

        .cart-qty-value {
            width: 30px;
            text-align: center;
            font-size: 14px;
            font-weight: 600;
        }

        .cart-item-remove {
            margin-left: auto;
            background: none;
            border: none;
            color: #e53935;
            cursor: pointer;
            padding: 4px;
            flex-shrink: 0;
        }

        .cart-footer {
            padding: 24px;
            border-top: 1px solid #f0f0f0;
            background: white;
            flex-shrink: 0;
        }

        .cart-total {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 16px;
        }

        .cart-total-label {
            color: #888;
            font-size: 14px;
        }

        .cart-total-value {
            font-size: 20px;
            font-weight: 700;
            color: #2196F3;
        }

        .checkout-btn {
            width: 100%;
            padding: 16px;
            background: #2196F3;
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.2s;
        }

        .checkout-btn:hover {
            background: #1976D2;
        }

        .checkout-btn:disabled {
            background: #ccc;
            cursor: not-allowed;
        }

        /* Toast Notification */
        .toast {
            position: fixed;
            top: -100px;
            left: 50%;
            transform: translateX(-50%);
            background: white;
            padding: 14px 24px;
            border-radius: 50px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.15);
            display: flex;
            align-items: center;
            gap: 12px;
            z-index: 300;
            transition: top 0.3s ease-out;
            white-space: nowrap;
        }

        .toast.active {
            top: 80px;
        }

        .toast-icon {
            width: 24px;
            height: 24px;
            background: #2196F3;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .toast-icon svg {
            color: white;
            width: 14px;
            height: 14px;
        }

        .toast-message {
            font-size: 14px;
            font-weight: 500;
            color: #1a1a1a;
        }

        /* Mobile Menu */
        .mobile-menu {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: white;
            z-index: 150;
            padding: 80px 24px 24px;
            display: none;
            overflow: hidden;
        }

        .mobile-menu.active {
            display: block;
            animation: fadeIn 0.2s ease-out;
        }

        .mobile-menu a {
            display: block;
            padding: 16px 0;
            color: #1a1a1a;
            text-decoration: none;
            font-size: 18px;
            font-weight: 500;
            border-bottom: 1px solid #f0f0f0;
        }

        /* Checkout Modal */
        .checkout-modal {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.5);
            z-index: 300;
            display: none;
            align-items: center;
            justify-content: center;
            padding: 20px;
            overflow: hidden;
        }

        .checkout-modal.active {
            display: flex;
            animation: fadeIn 0.2s ease-out;
        }

        .checkout-box {
            background: white;
            border-radius: 20px;
            padding: 32px;
            width: 100%;
            max-width: 360px;
            text-align: center;
            animation: scaleIn 0.3s ease-out;
        }

        .checkout-title {
            font-size: 20px;
            font-weight: 700;
            color: #1a1a1a;
            margin-bottom: 8px;
        }

        .checkout-subtitle {
            font-size: 14px;
            color: #888;
            margin-bottom: 24px;
        }

        .pin-input-container {
            display: flex;
            gap: 12px;
            justify-content: center;
            margin-bottom: 24px;
        }

        .pin-input {
            width: 50px;
            height: 60px;
            border: 2px solid #e0e0e0;
            border-radius: 12px;
            text-align: center;
            font-size: 24px;
            font-weight: 700;
            color: #1a1a1a;
            outline: none;
            transition: border-color 0.2s;
        }

        .pin-input:focus {
            border-color: #2196F3;
        }

        .pin-input::-webkit-outer-spin-button,
        .pin-input::-webkit-inner-spin-button {
            -webkit-appearance: none;
            margin: 0;
        }

        .pin-input[type=number] {
            -moz-appearance: textfield;
        }

        .continue-btn {
            width: 100%;
            padding: 16px;
            background: #2196F3;
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.2s;
            margin-bottom: 16px;
        }

        .continue-btn:hover {
            background: #1976D2;
        }

        .continue-btn:disabled {
            background: #ccc;
            cursor: not-allowed;
        }

        .client-area-link {
            font-size: 13px;
            color: #888;
        }

        .client-area-link a {
            color: #2196F3;
            text-decoration: none;
        }

        .client-area-link a:hover {
            text-decoration: underline;
        }

        /* Success Animation */
        .success-content {
            display: none;
        }

        .success-content.active {
            display: block;
        }

        .pin-content {
            display: block;
        }

        .pin-content.hidden {
            display: none;
        }

        .success-circle {
            width: 100px;
            height: 100px;
            background: #4CAF50;
            border-radius: 50%;
            margin: 0 auto 24px;
            display: flex;
            align-items: center;
            justify-content: center;
            animation: circleGrow 0.4s ease-out forwards;
        }

        .success-circle svg {
            width: 50px;
            height: 50px;
            stroke: white;
            stroke-width: 3;
            fill: none;
            stroke-dasharray: 100;
            stroke-dashoffset: 100;
            animation: checkmark 0.4s ease-out 0.3s forwards;
        }

        .success-title {
            font-size: 24px;
            font-weight: 700;
            color: #4CAF50;
            margin-bottom: 8px;
        }

        .success-subtitle {
            font-size: 13px;
            color: #888;
            margin-bottom: 24px;
        }

        .success-client-area {
            font-size: 12px;
            color: #888;
        }

        /* Confetti Container */
        .confetti-container {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
            z-index: 400;
            overflow: hidden;
        }

        .confetti {
            position: absolute;
            width: 10px;
            height: 10px;
            animation: confetti 3s ease-out forwards;
        }

        /* Desktop Styles */
        @media (min-width: 768px) {
            .header {
                padding: 16px 48px;
            }

            .nav-desktop {
                display: flex;
            }

            .menu-btn {
                display: none;
            }

            .hero {
                padding: 140px 48px 100px;
            }

            .hero-title {
                font-size: 48px;
            }

            .hero-description {
                font-size: 16px;
            }

            .products-section {
                padding: 80px 48px;
            }

            .section-title {
                font-size: 28px;
            }

            .products-grid {
                grid-template-columns: repeat(3, 1fr);
                gap: 24px;
            }

            .product-info {
                padding: 20px;
            }

            .product-name {
                font-size: 16px;
            }

            .product-price {
                font-size: 16px;
            }

            .footer {
                padding: 60px 48px 32px;
            }

            .footer-content {
                grid-template-columns: 1fr auto;
            }

            .footer-links {
                grid-template-columns: repeat(2, auto);
                gap: 64px;
            }

            .toast.active {
                top: 24px;
            }
        }

        @media (min-width: 1024px) {
            .hero-circle-1 {
                width: 600px;
                height: 600px;
                top: -150px;
                right: -100px;
            }

            .hero-circle-2 {
                width: 300px;
                height: 300px;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="header">
        <a href="#" class="logo">cotec</a>
        
        <nav class="nav-desktop">
            <a href="#">Inicio</a>
            <a href="#produtos">Produtos</a>
            <a href="#contato">Contato</a>
        </nav>
        
        <div class="header-actions">
            <button class="icon-btn" aria-label="Buscar">
                <svg width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <circle cx="11" cy="11" r="8"/>
                    <path d="m21 21-4.35-4.35"/>
                </svg>
            </button>
            
            <button class="icon-btn cart-btn" id="cartBtn" aria-label="Carrinho">
                <svg width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/>
                    <line x1="3" y1="6" x2="21" y2="6"/>
                    <path d="M16 10a4 4 0 0 1-8 0"/>
                </svg>
                <span class="cart-badge hidden" id="cartBadge">0</span>
            </button>
            
            <button class="icon-btn menu-btn" id="menuBtn" aria-label="Menu">
                <svg width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <line x1="3" y1="12" x2="21" y2="12"/>
                    <line x1="3" y1="6" x2="21" y2="6"/>
                    <line x1="3" y1="18" x2="21" y2="18"/>
                </svg>
            </button>
        </div>
    </header>

    <!-- Mobile Menu -->
    <div class="mobile-menu" id="mobileMenu">
        <a href="#" onclick="closeMobileMenu()">Inicio</a>
        <a href="#produtos" onclick="closeMobileMenu()">Produtos</a>
        <a href="#contato" onclick="closeMobileMenu()">Contato</a>
    </div>

    <!-- Hero Section -->
    <section class="hero">
        <div class="hero-circle-1"></div>
        <div class="hero-circle-2"></div>
        <div class="hero-content">
            <p class="hero-tag animate-fade-in-up animate-delay-1">NOVIDADES</p>
            <h1 class="hero-title animate-fade-in-up animate-delay-2">Tecnologia que <span>simplifica</span> seu dia</h1>
            <p class="hero-description animate-fade-in-up animate-delay-3">Descubra nossa selecao de produtos tech com design minimalista e qualidade premium.</p>
            <a href="#produtos" class="btn-primary animate-fade-in-up animate-delay-4">
                Ver produtos
                <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path d="M5 12h14M12 5l7 7-7 7"/>
                </svg>
            </a>
        </div>
    </section>

    <!-- Products Section -->
    <section class="products-section" id="produtos">
        <h2 class="section-title animate-fade-in-up animate-delay-4">Destaques</h2>
        
        <div class="filter-tabs animate-fade-in-up animate-delay-5">
            <button class="filter-tab active" data-filter="todos">Todos</button>
            <button class="filter-tab" data-filter="audio">Audio</button>
            <button class="filter-tab" data-filter="wearable">Wearable</button>
            <button class="filter-tab" data-filter="acessorios">Acessorios</button>
        </div>
        
        <div class="products-grid" id="productsGrid">
            <!-- Products will be rendered here by JavaScript -->
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer" id="contato">
        <div class="footer-content">
            <div class="footer-brand">
                <a href="#" class="logo">cotec</a>
                <p>Tecnologia minimalista para o seu dia a dia. Qualidade e design em cada detalhe.</p>
            </div>
            <div class="footer-links">
                <div class="footer-column">
                    <h4>Loja</h4>
                    <a href="#">Produtos</a>
                    <a href="#">Categorias</a>
                    <a href="#">Ofertas</a>
                </div>
                <div class="footer-column">
                    <h4>Suporte</h4>
                    <a href="#">Contato</a>
                    <a href="#">FAQ</a>
                    <a href="#">Trocas</a>
                </div>
            </div>
        </div>
        <div class="footer-bottom">
            &copy; 2026 Cotec. Todos os direitos reservados.
        </div>
    </footer>

    <!-- Product Modal -->
    <div class="modal-overlay" id="productModal">
        <div class="modal">
            <button class="modal-close" onclick="closeProductModal()">
                <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path d="M18 6L6 18M6 6l12 12"/>
                </svg>
            </button>
            <img class="modal-image" id="modalImage" src="" alt="">
            <div class="modal-content">
                <p class="modal-category" id="modalCategory"></p>
                <h3 class="modal-title" id="modalTitle"></h3>
                <p class="modal-price" id="modalPrice"></p>
                <p class="modal-description" id="modalDescription"></p>
                
                <div class="quantity-selector">
                    <span class="quantity-label">Quantidade:</span>
                    <button class="quantity-btn" onclick="decreaseQuantity()">-</button>
                    <span class="quantity-value" id="quantityValue">1</span>
                    <button class="quantity-btn" onclick="increaseQuantity()">+</button>
                </div>
                
                <button class="add-to-cart-btn" onclick="addToCart()">
                    <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/>
                        <line x1="3" y1="6" x2="21" y2="6"/>
                        <path d="M16 10a4 4 0 0 1-8 0"/>
                    </svg>
                    Adicionar ao carrinho
                </button>
            </div>
        </div>
    </div>

    <!-- Cart Sidebar -->
    <div class="cart-overlay" id="cartOverlay" onclick="closeCart()"></div>
    <div class="cart-sidebar" id="cartSidebar">
        <div class="cart-header">
            <div class="cart-header-title">
                <svg width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/>
                    <line x1="3" y1="6" x2="21" y2="6"/>
                    <path d="M16 10a4 4 0 0 1-8 0"/>
                </svg>
                Carrinho <span class="cart-count" id="cartCount">(0)</span>
            </div>
            <button class="cart-close" onclick="closeCart()">
                <svg width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path d="M18 6L6 18M6 6l12 12"/>
                </svg>
            </button>
        </div>
        
        <div class="cart-items" id="cartItems">
            <div class="cart-empty">Seu carrinho esta vazio</div>
        </div>
        
        <div class="cart-footer">
            <div class="cart-total">
                <span class="cart-total-label">Total</span>
                <span class="cart-total-value" id="cartTotal">R$ 0,00</span>
            </div>
            <button class="checkout-btn" id="checkoutBtn" onclick="openCheckout()">Finalizar compra</button>
        </div>
    </div>

    <!-- Toast Notification -->
    <div class="toast" id="toast">
        <div class="toast-icon">
            <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24">
                <polyline points="20,6 9,17 4,12"/>
            </svg>
        </div>
        <span class="toast-message" id="toastMessage">Produto adicionado ao carrinho!</span>
    </div>

    <!-- Checkout Modal -->
    <div class="checkout-modal" id="checkoutModal">
        <div class="checkout-box">
            <div class="pin-content" id="pinContent">
                <h3 class="checkout-title">Finalizar Compra</h3>
                <p class="checkout-subtitle">Digite sua senha de 4 digitos</p>
                
                <div class="pin-input-container">
                    <input type="number" class="pin-input" id="pin1" maxlength="1" oninput="handlePinInput(this, 1)">
                    <input type="number" class="pin-input" id="pin2" maxlength="1" oninput="handlePinInput(this, 2)">
                    <input type="number" class="pin-input" id="pin3" maxlength="1" oninput="handlePinInput(this, 3)">
                    <input type="number" class="pin-input" id="pin4" maxlength="1" oninput="handlePinInput(this, 4)">
                </div>
                
                <button class="continue-btn" id="continueBtn" onclick="processPayment()">Continuar</button>
                
                <p class="client-area-link"><a href="#">Area do cliente</a></p>
            </div>
            
            <div class="success-content" id="successContent">
                <div class="success-circle">
                    <svg viewBox="0 0 24 24">
                        <polyline points="20,6 9,17 4,12"/>
                    </svg>
                </div>
                <h3 class="success-title">Compra aprovada!</h3>
                <p class="success-subtitle">Obrigado pela sua compra</p>
                <p class="success-client-area">Area do cliente</p>
            </div>
        </div>
    </div>

    <!-- Confetti Container -->
    <div class="confetti-container" id="confettiContainer"></div>

    <!-- Audio -->
    <audio id="successSound" preload="auto">
        <source src="data:audio/mp3;base64,SUQzBAAAAAAAI1RTU0UAAAAPAAADTGF2ZjU4Ljc2LjEwMAAAAAAAAAAAAAAA//tQAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAWGluZwAAAA8AAAACAAABhgC7u7u7u7u7u7u7u7u7u7u7u7u7u7u7u7u7u7u7u7u7u7u7u7u7u7u7u7u7u7u7u7u7u7u7//////////////////////////////////////////////////////////////////8AAAAATGF2YzU4LjEzAAAAAAAAAAAAAAAAJAAAAAAAAAAAAYYNbkAIAAAAAAAAAAAAAAAAAAAA//tQAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAWGluZwAAAA8AAAACAAABhgC7u7u7u7u7u7u7u7u7u7u7u7u7u7u7u7u7u7u7u7u7u7u7u7u7u7u7u7u7u7u7u7u7u7u7//////////////////////////////////////////////////////////////////8AAAAATGF2YzU4LjEzAAAAAAAAAAAAAAAAJAAAAAAAAAAAAYYNbkAIAAAAAAAAAAAAAAAAAAA=" type="audio/mp3">
    </audio>

    <script>
        // Products Data
        const products = [
            {
                id: 1,
                name: "Headphone Bluetooth",
                category: "audio",
                categoryLabel: "AUDIO",
                price: 299.90,
                image: "https://images.unsplash.com/photo-1505740420928-5e560c06d30e?w=400&h=400&fit=crop&auto=format",
                description: "Headphone over-ear com cancelamento de ruido ativo, Bluetooth 5.3 e ate 30h de bateria. Som Hi-Fi com drivers de 40mm."
            },
            {
                id: 2,
                name: "Smartwatch Pro",
                category: "wearable",
                categoryLabel: "WEARABLE",
                price: 599.90,
                image: "https://images.unsplash.com/photo-1546868871-7041f2a55e12?w=400&h=400&fit=crop&auto=format",
                description: "Smartwatch com tela AMOLED de 1.9\", GPS integrado, monitoramento cardiaco 24h e resistencia a agua 5ATM."
            },
            {
                id: 3,
                name: "Caixa de Som Portatil",
                category: "audio",
                categoryLabel: "AUDIO",
                price: 189.90,
                image: "https://images.unsplash.com/photo-1608043152269-423dbba4e7e1?w=400&h=400&fit=crop&auto=format",
                description: "Caixa de som Bluetooth com 20W de potencia, a prova d'agua IPX7 e ate 12h de reproducao continua."
            },
            {
                id: 4,
                name: "Earbuds Wireless",
                category: "audio",
                categoryLabel: "AUDIO",
                price: 249.90,
                image: "https://images.unsplash.com/photo-1590658268037-6bf12165a8df?w=400&h=400&fit=crop&auto=format",
                description: "Fones de ouvido sem fio com cancelamento de ruido ativo, Bluetooth 5.3 e 8h de bateria por carga."
            },
            {
                id: 5,
                name: "Suporte para Notebook",
                category: "acessorios",
                categoryLabel: "ACESSORIOS",
                price: 159.90,
                image: "https://images.unsplash.com/photo-1527864550417-7fd91fc51a46?w=400&h=400&fit=crop&auto=format",
                description: "Suporte ergonomico em aluminio com ajuste de altura, compativel com notebooks de 11\" a 17\"."
            },
            {
                id: 6,
                name: "Hub USB-C 6 em 1",
                category: "acessorios",
                categoryLabel: "ACESSORIOS",
                price: 199.90,
                image: "https://images.unsplash.com/photo-1625723044792-44de16ccb4e9?w=400&h=400&fit=crop&auto=format",
                description: "Hub USB-C com 2x USB-A, 1x HDMI 4K, 1x SD Card, 1x Micro SD e 1x USB-C Power Delivery."
            }
        ];

        let cart = [];
        let currentProduct = null;
        let selectedQuantity = 1;

        // Initialize
        document.addEventListener('DOMContentLoaded', () => {
            renderProducts('todos');
            setupFilterTabs();
        });

        // Render Products
        function renderProducts(filter) {
            const grid = document.getElementById('productsGrid');
            const filtered = filter === 'todos' 
                ? products 
                : products.filter(p => p.category === filter);
            
            grid.innerHTML = filtered.map((product, index) => `
                <div class="product-card animate-fade-in-up" style="animation-delay: ${0.1 + index * 0.05}s; opacity: 0;" onclick="openProductModal(${product.id})">
                    <img class="product-image" src="${product.image}" alt="${product.name}">
                    <div class="product-info">
                        <p class="product-category">${product.categoryLabel}</p>
                        <h3 class="product-name">${product.name}</h3>
                        <p class="product-price">R$ ${product.price.toFixed(2).replace('.', ',')}</p>
                    </div>
                </div>
            `).join('');
        }

        // Filter Tabs
        function setupFilterTabs() {
            document.querySelectorAll('.filter-tab').forEach(tab => {
                tab.addEventListener('click', () => {
                    document.querySelectorAll('.filter-tab').forEach(t => t.classList.remove('active'));
                    tab.classList.add('active');
                    renderProducts(tab.dataset.filter);
                });
            });
        }

        // Product Modal
        function openProductModal(productId) {
            currentProduct = products.find(p => p.id === productId);
            selectedQuantity = 1;
            
            document.getElementById('modalImage').src = currentProduct.image;
            document.getElementById('modalCategory').textContent = currentProduct.categoryLabel;
            document.getElementById('modalTitle').textContent = currentProduct.name;
            document.getElementById('modalPrice').textContent = `R$ ${currentProduct.price.toFixed(2).replace('.', ',')}`;
            document.getElementById('modalDescription').textContent = currentProduct.description;
            document.getElementById('quantityValue').textContent = selectedQuantity;
            
            document.getElementById('productModal').classList.add('active');
            document.body.style.overflow = 'hidden';
        }

        function closeProductModal() {
            document.getElementById('productModal').classList.remove('active');
            document.body.style.overflow = '';
        }

        function increaseQuantity() {
            selectedQuantity++;
            document.getElementById('quantityValue').textContent = selectedQuantity;
        }

        function decreaseQuantity() {
            if (selectedQuantity > 1) {
                selectedQuantity--;
                document.getElementById('quantityValue').textContent = selectedQuantity;
            }
        }

        // Cart Functions
        function addToCart() {
            const existingItem = cart.find(item => item.id === currentProduct.id);
            
            if (existingItem) {
                existingItem.quantity += selectedQuantity;
            } else {
                cart.push({
                    ...currentProduct,
                    quantity: selectedQuantity
                });
            }
            
            updateCartUI();
            closeProductModal();
            showToast(`${currentProduct.name} adicionado ao carrinho!`);
        }

        function updateCartUI() {
            const totalItems = cart.reduce((sum, item) => sum + item.quantity, 0);
            const totalPrice = cart.reduce((sum, item) => sum + (item.price * item.quantity), 0);
            
            // Update badge
            const badge = document.getElementById('cartBadge');
            badge.textContent = totalItems;
            badge.classList.toggle('hidden', totalItems === 0);
            
            // Update cart count
            document.getElementById('cartCount').textContent = `(${totalItems})`;
            
            // Update total
            document.getElementById('cartTotal').textContent = `R$ ${totalPrice.toFixed(2).replace('.', ',')}`;
            
            // Update checkout button state
            document.getElementById('checkoutBtn').disabled = cart.length === 0;
            
            // Update cart items
            const cartItemsContainer = document.getElementById('cartItems');
            
            if (cart.length === 0) {
                cartItemsContainer.innerHTML = '<div class="cart-empty">Seu carrinho esta vazio</div>';
            } else {
                cartItemsContainer.innerHTML = cart.map(item => `
                    <div class="cart-item">
                        <img class="cart-item-image" src="${item.image}" alt="${item.name}">
                        <div class="cart-item-info">
                            <p class="cart-item-category">${item.categoryLabel}</p>
                            <h4 class="cart-item-name">${item.name}</h4>
                            <p class="cart-item-price">R$ ${item.price.toFixed(2).replace('.', ',')}</p>
                            <div class="cart-item-actions">
                                <button class="cart-qty-btn" onclick="updateCartQuantity(${item.id}, -1)">-</button>
                                <span class="cart-qty-value">${item.quantity}</span>
                                <button class="cart-qty-btn" onclick="updateCartQuantity(${item.id}, 1)">+</button>
                            </div>
                        </div>
                        <button class="cart-item-remove" onclick="removeFromCart(${item.id})">
                            <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path d="M3 6h18M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
                            </svg>
                        </button>
                    </div>
                `).join('');
            }
        }

        function updateCartQuantity(productId, change) {
            const item = cart.find(i => i.id === productId);
            if (item) {
                item.quantity += change;
                if (item.quantity <= 0) {
                    cart = cart.filter(i => i.id !== productId);
                }
                updateCartUI();
            }
        }

        function removeFromCart(productId) {
            cart = cart.filter(i => i.id !== productId);
            updateCartUI();
        }

        function openCart() {
            document.getElementById('cartOverlay').classList.add('active');
            document.getElementById('cartSidebar').classList.add('active');
            document.body.style.overflow = 'hidden';
        }

        function closeCart() {
            document.getElementById('cartOverlay').classList.remove('active');
            document.getElementById('cartSidebar').classList.remove('active');
            document.body.style.overflow = '';
        }

        // Cart button click
        document.getElementById('cartBtn').addEventListener('click', openCart);

        // Toast
        function showToast(message) {
            const toast = document.getElementById('toast');
            document.getElementById('toastMessage').textContent = message;
            toast.classList.add('active');
            
            setTimeout(() => {
                toast.classList.remove('active');
            }, 3000);
        }

        // Mobile Menu
        document.getElementById('menuBtn').addEventListener('click', () => {
            document.getElementById('mobileMenu').classList.toggle('active');
        });

        function closeMobileMenu() {
            document.getElementById('mobileMenu').classList.remove('active');
        }

        // Close modal on overlay click
        document.getElementById('productModal').addEventListener('click', (e) => {
            if (e.target === document.getElementById('productModal')) {
                closeProductModal();
            }
        });

        // Checkout Functions
        function openCheckout() {
            if (cart.length === 0) return;
            
            closeCart();
            document.getElementById('checkoutModal').classList.add('active');
            document.getElementById('pinContent').classList.remove('hidden');
            document.getElementById('successContent').classList.remove('active');
            
            // Clear PIN inputs
            for (let i = 1; i <= 4; i++) {
                document.getElementById(`pin${i}`).value = '';
            }
            document.getElementById('pin1').focus();
            document.body.style.overflow = 'hidden';
        }

        function closeCheckout() {
            document.getElementById('checkoutModal').classList.remove('active');
            document.body.style.overflow = '';
        }

        function handlePinInput(input, index) {
            // Only allow single digit
            if (input.value.length > 1) {
                input.value = input.value.slice(-1);
            }
            
            // Move to next input
            if (input.value.length === 1 && index < 4) {
                document.getElementById(`pin${index + 1}`).focus();
            }
            
            // Check if all inputs are filled
            let allFilled = true;
            for (let i = 1; i <= 4; i++) {
                if (document.getElementById(`pin${i}`).value === '') {
                    allFilled = false;
                    break;
                }
            }
        }

        function processPayment() {
            // Check if all PINs are filled
            let pin = '';
            for (let i = 1; i <= 4; i++) {
                const val = document.getElementById(`pin${i}`).value;
                if (val === '') {
                    document.getElementById(`pin${i}`).focus();
                    return;
                }
                pin += val;
            }
            
            // Show success
            document.getElementById('pinContent').classList.add('hidden');
            document.getElementById('successContent').classList.add('active');
            
            // Play sound
            try {
                const audio = new Audio('data:audio/wav;base64,UklGRl9vT19teleGFtcGxlAA==');
                // Create a simple success beep
                const audioCtx = new (window.AudioContext || window.webkitAudioContext)();
                const oscillator = audioCtx.createOscillator();
                const gainNode = audioCtx.createGain();
                
                oscillator.connect(gainNode);
                gainNode.connect(audioCtx.destination);
                
                oscillator.frequency.value = 800;
                oscillator.type = 'sine';
                gainNode.gain.value = 0.3;
                
                oscillator.start();
                gainNode.gain.exponentialRampToValueAtTime(0.01, audioCtx.currentTime + 0.5);
                oscillator.stop(audioCtx.currentTime + 0.5);
            } catch (e) {
                // Audio not supported
            }
            
            // Create confetti
            createConfetti();
            
            // Clear cart
            cart = [];
            updateCartUI();
            
            // Close modal after delay
            setTimeout(() => {
                closeCheckout();
            }, 4000);
        }

        function createConfetti() {
            const container = document.getElementById('confettiContainer');
            const colors = ['#2196F3', '#4CAF50', '#FFC107', '#E91E63', '#9C27B0', '#FF5722'];
            
            for (let i = 0; i < 100; i++) {
                const confetti = document.createElement('div');
                confetti.className = 'confetti';
                confetti.style.left = Math.random() * 100 + '%';
                confetti.style.top = '-10px';
                confetti.style.backgroundColor = colors[Math.floor(Math.random() * colors.length)];
                confetti.style.animationDelay = Math.random() * 0.5 + 's';
                confetti.style.animationDuration = (Math.random() * 2 + 2) + 's';
                
                // Random shapes
                if (Math.random() > 0.5) {
                    confetti.style.borderRadius = '50%';
                } else {
                    confetti.style.width = '8px';
                    confetti.style.height = '16px';
                }
                
                container.appendChild(confetti);
                
                // Remove after animation
                setTimeout(() => {
                    confetti.remove();
                }, 4000);
            }
        }

        // Close checkout on overlay click
        document.getElementById('checkoutModal').addEventListener('click', (e) => {
            if (e.target === document.getElementById('checkoutModal')) {
                closeCheckout();
            }
        });

        // Close on escape key
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                closeProductModal();
                closeCart();
                closeMobileMenu();
                closeCheckout();
            }
        });

        // Handle backspace in PIN inputs
        document.querySelectorAll('.pin-input').forEach((input, index) => {
            input.addEventListener('keydown', (e) => {
                if (e.key === 'Backspace' && input.value === '' && index > 0) {
                    document.getElementById(`pin${index}`).focus();
                }
            });
        });
    </script>
</body>
</html>
