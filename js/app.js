const API_URL = 'api/comments.php';
const REPLY_API_URL = 'api/replies.php';
const GENERIC_ERROR = 'No se pudo completar la operación. Intentá de nuevo más tarde';

document.addEventListener('DOMContentLoaded', () => {
    loadComments();
    setupForm();
    setupReplyHandlers();
});

function setupForm() {
    const form = document.getElementById('commentForm');
    form.addEventListener('submit', async (e) => {
        e.preventDefault();

        const button = form.querySelector('button[type="submit"]');
        button.disabled = true;
        clearFormMessage(form);

        const author = document.getElementById('author').value.trim();
        const content = document.getElementById('content').value.trim();

        try {
            const response = await fetch(API_URL, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ author, content })
            });

            const data = await response.json();

            if (data.success) {
                form.reset();
                await loadComments();
            } else {
                showFormMessage(form, data.error || GENERIC_ERROR, 'error');
            }
        } catch (error) {
            showFormMessage(form, GENERIC_ERROR, 'error');
        } finally {
            button.disabled = false;
        }
    });
}

function setupReplyHandlers() {
    const container = document.getElementById('commentsContainer');

    container.addEventListener('submit', async (e) => {
        const form = e.target;
        if (!form.classList.contains('reply-form')) {
            return;
        }

        e.preventDefault();

        const button = form.querySelector('button[type="submit"]');
        button.disabled = true;

        const author = form.querySelector('.reply-author').value.trim();
        const content = form.querySelector('.reply-content').value.trim();

        try {
            const response = await fetch(REPLY_API_URL, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    author,
                    content,
                    comment_id: form.dataset.commentId
                })
            });

            const data = await response.json();

            if (data.success) {
                form.reset();
                await loadComments();
            } else {
                showFormMessage(form, data.error || GENERIC_ERROR, 'error');
            }
        } catch (error) {
            showFormMessage(form, GENERIC_ERROR, 'error');
        } finally {
            button.disabled = false;
        }
    });
}

async function loadComments() {
    const container = document.getElementById('commentsContainer');

    try {
        const response = await fetch(API_URL);
        const data = await response.json();

        if (data.success && data.comments.length > 0) {
            document.getElementById('commentCount').textContent = `(${data.comments.length})`;
            container.innerHTML = data.comments.map(comment => `
                <div class="comment-card" data-id="${escapeHtml(comment.id)}">
                    <div class="comment-header">
                        <span class="comment-author">${escapeHtml(comment.author)}</span>
                        <span class="comment-date">${formatDate(comment.created_at)}</span>
                    </div>
                    <div class="comment-content">${escapeHtml(comment.content)}</div>
                    ${renderReplies(comment.replies || [])}
                    <form class="reply-form" data-comment-id="${escapeHtml(comment.id)}">
                        <div class="form-group">
                            <label for="reply-author-${escapeHtml(comment.id)}">Nombre:</label>
                            <input type="text" id="reply-author-${escapeHtml(comment.id)}" class="reply-author" name="author" required minlength="2" maxlength="50" placeholder="Tu nombre">
                        </div>
                        <div class="form-group">
                            <label for="reply-content-${escapeHtml(comment.id)}">Respuesta:</label>
                            <textarea id="reply-content-${escapeHtml(comment.id)}" class="reply-content" name="content" required minlength="3" maxlength="500" placeholder="Escribí tu respuesta..." rows="2"></textarea>
                        </div>
                        <button type="submit" class="btn-secondary">Responder</button>
                    </form>
                </div>
            `).join('');
        } else {
            document.getElementById('commentCount').textContent = '(0)';
            container.innerHTML = '<p class="empty-state">Aún no hay comentarios</p>';
        }
    } catch (error) {
        container.innerHTML = `<p class="error-message">${GENERIC_ERROR}</p>`;
    }
}

function renderReplies(replies) {
    if (!replies.length) {
        return '';
    }

    return `
        <div class="replies">
            ${replies.map(reply => `
                <div class="reply-card" data-id="${escapeHtml(reply.id)}">
                    <div class="comment-header">
                        <span class="comment-author">${escapeHtml(reply.author)}</span>
                        <span class="comment-date">${formatDate(reply.created_at)}</span>
                    </div>
                    <div class="comment-content">${escapeHtml(reply.content)}</div>
                </div>
            `).join('')}
        </div>
    `;
}

function formatDate(dateString) {
    if (!dateString || dateString.length < 16) {
        return '';
    }

    const [datePart, timePart] = dateString.split(' ');
    const [year, month, day] = datePart.split('-');
    const [hour, minute] = timePart.split(':');

    return `${day}/${month}/${year} ${hour}:${minute}`;
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function clearFormMessage(form) {
    const existing = form.querySelector('.form-message');
    if (existing) {
        existing.remove();
    }
}

function showFormMessage(form, text, type) {
    clearFormMessage(form);

    const msg = document.createElement('div');
    msg.className = `form-message ${type === 'error' ? 'error-message' : 'success-message'}`;
    msg.textContent = text;

    form.insertBefore(msg, form.firstChild);

    if (type !== 'error') {
        setTimeout(() => msg.remove(), 3000);
    }
}
