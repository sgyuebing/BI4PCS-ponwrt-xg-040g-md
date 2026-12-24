#!/bin/bash
#
# https://github.com/P3TERX/Actions-OpenWrt
# File name: diy-part1.sh
# Description: OpenWrt DIY script part 1 (Before Update feeds)
#
# Copyright (c) 2019-2024 P3TERX <https://p3terx.com>
#
# This is free software, licensed under the MIT License.
# See /LICENSE for more information.
#

# Uncomment a feed source
#sed -i 's/^#\(.*helloworld\)/\1/' feeds.conf.default

# Add a feed source
#echo 'src-git helloworld https://github.com/fw876/helloworld' >>feeds.conf.default
#echo 'src-git passwall https://github.com/xiaorouji/openwrt-passwall' >>feeds.conf.default

# 上游 packages 已删除 lang/rust（3a9f8b5d），而 ponwrt 树没有主树 rust 支持，
# 把 packages feed 钉到删除之前的提交，恢复 rust-package.mk
sed -i 's|^src-git packages https://github.com/immortalwrt/packages.git$|src-git packages https://github.com/immortalwrt/packages.git;1d995816|' feeds.conf.default
grep -q 'packages.git;1d995816' feeds.conf.default || { echo "pin packages feed failed"; exit 1; }
