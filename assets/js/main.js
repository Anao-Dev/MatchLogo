// assets/js/main.js

// Inicializar todos os tooltips e popovers do Bootstrap
document.addEventListener('DOMContentLoaded', function() {
    // Inicializar toast (escondido por padrão)
    const toastEl = document.getElementById('matchToast');
    if (toastEl) {
        window.matchToast = new bootstrap.Toast(toastEl, { delay: 2000 });
    }
    
    // Adicionar classe active ao link atual baseado na URL
    const currentPage = window.location.pathname.split('/').pop() || 'index.html';
    const navLinks = document.querySelectorAll('.nav-link');
    
    navLinks.forEach(link => {
        const href = link.getAttribute('href');
        if (href === currentPage) {
            link.classList.add('active');
        } else {
            link.classList.remove('active');
        }
    });
});

// Função para animação do botão like
function animateLike(button) {
    // Animação de escala
    button.style.transition = 'transform 0.15s ease';
    button.style.transform = 'scale(1.3)';
    
    // Mudar ícone para coração preenchido
    const icon = button.querySelector('i');
    if (icon) {
        icon.classList.remove('bi-heart');
        icon.classList.add('bi-heart-fill');
        icon.style.color = '#F72585';
    }
    
    // Voltar ao normal
    setTimeout(() => {
        button.style.transform = 'scale(1)';
    }, 150);
    
    // Feedback sutil (pode ser expandido depois)
    console.log('Perfil curtido!');
}

// Função para mostrar toast de match
function showMatchToast() {
    if (window.matchToast) {
        window.matchToast.show();
        
        // Efeito de vibração suave no botão (se suportado)
        const matchButtons = document.querySelectorAll('.btn-match');
        matchButtons.forEach(btn => {
            btn.style.transition = '0.2s';
            btn.style.transform = 'scale(1.1)';
            setTimeout(() => {
                btn.style.transform = 'scale(1)';
            }, 200);
        });
        
        // Aqui você pode adicionar lógica de "match" real depois
        console.log('Match realizado com sucesso!');
    }
}

// Função para suavizar scroll quando clicar em links internos (se houver)
document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', function (e) {
        const href = this.getAttribute('href');
        if (href !== "#" && href.length > 1) {
            e.preventDefault();
            const target = document.querySelector(href);
            if (target) {
                target.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
            }
        }
    });
});

// Lazy loading para imagens (performance)
if ('loading' in HTMLImageElement.prototype) {
    const images = document.querySelectorAll('img[loading="lazy"]');
    images.forEach(img => {
        img.loading = 'lazy';
    });
}

// Pequena animação de entrada para cards quando aparecem na tela (opcional)
const observerOptions = {
    threshold: 0.1,
    rootMargin: '0px 0px -50px 0px'
};

const observer = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
        if (entry.isIntersecting) {
            entry.target.style.opacity = '1';
            entry.target.style.transform = 'translateY(0)';
        }
    });
}, observerOptions);

document.querySelectorAll('.profile-card, .feature-card').forEach(card => {
    card.style.opacity = '0';
    card.style.transform = 'translateY(20px)';
    card.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
    observer.observe(card);
});

// Prevenção de comportamento padrão para botões de demonstração
document.querySelectorAll('.btn-like, .btn-match').forEach(btn => {
    btn.addEventListener('click', (e) => {
        e.preventDefault();
    });
});