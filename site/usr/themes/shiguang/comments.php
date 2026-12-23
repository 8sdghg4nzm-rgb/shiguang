<?php if (!defined('__TYPECHO_ROOT_DIR__')) exit; ?>
<?php if (!defined('SG_IN_COMMENTS')): ?>
<section class="container section comments-section" id="comments">
<?php endif; ?>
    <?php $this->comments()->to($comments); ?>

    <div class="comments-head">
        <div>
            <p class="eyebrow">DISCUSSION</p>
            <h2 class="section-title">
                <?php if ($comments->have()): ?>
                    <?php $this->commentsNum('暂无评论', '1 条评论', '%d 条评论'); ?>
                <?php else: ?>
                    留言讨论
                <?php endif; ?>
            </h2>
        </div>
    </div>

    <?php if ($comments->have()): ?>
        <div class="comment-list-wrap">
            <?php $comments->listComments([
                'before'        => '<ol class="comment-list">',
                'after'         => '</ol>',
                'avatarSize'    => 44,
                'replyWord'     => '回复',
                'commentStatus' => '您的评论正在等待审核',
            ]); ?>
        </div>
        <nav class="comment-pager" aria-label="评论分页"><?php $comments->pageNav('上一页', '下一页', 2, '…', ['wrapClass' => 'pagination']); ?></nav>
    <?php endif; ?>

    <?php if ($this->allow('comment')): ?>
        <div id="<?php $this->respondId(); ?>" class="respond">
            <div class="cancel-comment-reply"><?php $comments->cancelReply('取消回复'); ?></div>

            <h3 class="respond-title" id="response"><?php _e('留下你的想法'); ?></h3>

            <form method="post" action="<?php $this->commentUrl(); ?>" id="comment-form" class="comment-form" role="form">
                <?php if ($this->user->hasLogin()): ?>
                    <p class="logged-in">
                        <?php _e('登录身份'); ?>：<a href="<?php $this->options->profileUrl(); ?>"><?php $this->user->screenName(); ?></a>
                        <a href="<?php $this->options->logoutUrl(); ?>" title="Logout"><?php _e('退出'); ?> &raquo;</a>
                    </p>
                <?php else: ?>
                    <div class="form-row">
                        <div class="form-field">
                            <label for="author"><?php _e('称呼'); ?><i>*</i></label>
                            <input type="text" name="author" id="author" value="<?php $this->remember('author'); ?>" placeholder="怎么称呼你" required>
                        </div>
                        <div class="form-field">
                            <label for="mail"><?php _e('邮箱'); ?><?php if ($this->options->commentsRequireMail): ?><i>*</i><?php endif; ?></label>
                            <input type="email" name="mail" id="mail" value="<?php $this->remember('mail'); ?>" placeholder="不会公开显示"<?php if ($this->options->commentsRequireMail): ?> required<?php endif; ?>>
                        </div>
                        <div class="form-field">
                            <label for="url"><?php _e('网站'); ?><?php if ($this->options->commentsRequireUrl): ?><i>*</i><?php endif; ?></label>
                            <input type="url" name="url" id="url" value="<?php $this->remember('url'); ?>" placeholder="https://（选填）"<?php if ($this->options->commentsRequireUrl): ?> required<?php endif; ?>>
                        </div>
                    </div>
                <?php endif; ?>
                <div class="form-field">
                    <label for="textarea"><?php _e('评论内容'); ?><i>*</i></label>
                    <textarea rows="6" name="text" id="textarea" placeholder="说点什么吧，友善交流～" required><?php $this->remember('text'); ?></textarea>
                </div>
                <div class="form-submit">
                    <button type="submit" class="btn btn-primary"><?php _e('发表评论'); ?><?php echo sg_icon('arrow-right'); ?></button>
                    <span class="form-hint">邮箱仅用于接收回复通知，不会公开。</span>
                </div>
            </form>
        </div>
    <?php else: ?>
        <div class="comments-closed"><?php _e('评论已关闭'); ?></div>
    <?php endif; ?>
<?php if (!defined('SG_IN_COMMENTS')): ?>
</section>
<?php endif; ?>
