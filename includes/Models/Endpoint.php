<?php

namespace RestRoutes\Models;

class Endpoint {

	private $parameters;
	private $capability;
	private $method;
	private $callback;
	private $permissionCallback;
	private $action;
	private $createPost;
	private $displayData;
	private $enabled;

	/**
	 * @return bool
	 */
	public function getEnabled() {
		return $this->enabled;
	}

	/**
	 * @param bool $enabled
	 *
	 * @return $this
	 */
	public function setEnabled( $enabled ) {
		$this->enabled = $enabled;

		return $this;
	}

	/**
	 * @return mixed
	 */
	public function getDisplayData() {
		return $this->displayData;
	}

	/**
	 * @param mixed $displayData
	 */
	public function setDisplayData( $displayData ) {
		$this->displayData = $displayData;
	}

	/**
	 * @return mixed
	 */
	public function getCreatePost() {
		return $this->createPost;
	}

	/**
	 * @param mixed $createPost
	 */
	public function setCreatePost( $createPost ) {
		$this->createPost = $createPost;
	}

	/**
	 * @return mixed
	 */
	public function getAction() {
		return $this->action;
	}

	/**
	 * @param mixed $action
	 */
	public function setAction( $action ) {
		$this->action = $action;
	}

	/**
	 * @return mixed
	 */
	public function getPermissionCallback() {
		return $this->permissionCallback;
	}

	/**
	 * @param mixed $permissionCallback
	 */
	public function setPermissionCallback( $permissionCallback ) {
		$this->permissionCallback = $permissionCallback;
	}

	/**
	 * @return Parameter[]
	 */
	public function getParameters() {
		return $this->parameters;
	}

	/**
	 * @param mixed $parameters
	 */
	public function setParameters( $parameters ) {
		$this->parameters = $parameters;
	}

	/**
	 * @return mixed
	 */
	public function getCapability() {
		return $this->capability;
	}

	/**
	 * @param mixed $capability
	 */
	public function setCapability( $capability ) {
		$this->capability = $capability;
	}

	/**
	 * @return mixed
	 */
	public function getMethod() {
		return $this->method;
	}

	/**
	 * @param mixed $method
	 */
	public function setMethod( $method ) {
		$this->method = $method;
	}

	/**
	 * @return mixed
	 */
	public function getCallback() {
		return $this->callback;
	}

	/**
	 * @param mixed $callback
	 */
	public function setCallback( $callback ) {
		$this->callback = $callback;
	}


}